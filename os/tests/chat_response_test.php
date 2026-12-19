<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/bootstrap.php';

$failures=[];
$assert=static function(bool $condition,string $message)use(&$failures):void{if(!$condition)$failures[]=$message;};
$normal=os_gemini_decode_response(['candidates'=>[['content'=>['parts'=>[['text'=>'Hello'],['text'=>' there.']]],'finishReason'=>'STOP']]],5000);
$assert($normal['content']==='Hello there.','Response text parts are joined in order.');
$assert($normal['response_truncated']===false,'A normal finish is not marked truncated.');
$assert($normal['max_output_tokens']===5000,'Configured response cap is included in metadata.');
$capped=os_gemini_decode_response(['candidates'=>[['content'=>['parts'=>[['text'=>'Partial response']]],'finishReason'=>'MAX_TOKENS']]],5000);
$assert($capped['response_truncated']===true,'MAX_TOKENS is reported as a truncated response.');
try{os_gemini_decode_response(['candidates'=>[['content'=>['parts'=>[]],'finishReason'=>'STOP']]],5000);$failures[]='Empty candidate responses must be rejected.';}catch(RuntimeException){}
$tool=os_gemini_decode_response(['candidates'=>[['content'=>['parts'=>[['functionCall'=>['name'=>'create_note','args'=>['title'=>'A note','content'=>'Remember this','note_type'=>'general']]]]],'finishReason'=>'STOP']]],5000);
$assert($tool['content']!=='','A function-call-only response receives review guidance.');
$assert(($tool['tool_calls'][0]['name']??'')==='create_note','Supported Gemini function calls are decoded.');
$declarations=os_gemini_tools()[0]['functionDeclarations']??[];
$assert(count($declarations)===2&&$declarations[0]['name']==='create_note'&&$declarations[1]['name']==='create_reminder','Only the supported note and reminder actions are declared.');
$streamEvent=os_gemini_decode_stream_event(json_encode(['candidates'=>[['content'=>['parts'=>[['text'=>'Streamed '],['text'=>'text'],['thought'=>true,'text'=>'hidden']]],'finishReason'=>'STOP']]]));
$assert($streamEvent['text']==='Streamed text','Streaming event decoder emits visible text parts and omits thoughts.');
$streamTool=os_gemini_decode_stream_event(json_encode(['candidates'=>[['content'=>['parts'=>[['functionCall'=>['name'=>'create_reminder','args'=>['title'=>'Call back']]]]],'finishReason'=>'STOP']]]));
$assert(($streamTool['tool_calls'][0]['name']??'')==='create_reminder','Streaming event decoder captures function calls.');
try{os_gemini_decode_stream_event('{not json');$failures[]='Malformed Gemini stream events must be rejected.';}catch(RuntimeException){}
if($failures){foreach($failures as $failure)fwrite(STDERR,"FAIL: {$failure}\n");exit(1);}
echo "PASS: Gemini response cap, function proposals, and streaming event decoding\n";
