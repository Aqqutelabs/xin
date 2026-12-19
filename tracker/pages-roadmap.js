(function(){
  'use strict';

  const milestones=[
    ['P01','Visual Foundation — Design Tokens, Themes and Responsive Foundations','Cycle 03',[
      'Audit existing page presentation','Design token system','Typography system','Responsive layout engine','Reusable component styling','Theme management','Initial theme presets','Accessibility and performance']],
    ['P02','Visual Foundation — Media, Visual Sections and Professional Templates','Cycle 05',[
      'Media management','Image configuration','Video hero','Gallery layouts','Visual section presets','Initial templates','Template editing','Responsive preview']],
    ['P03','Professional Elements — Identity, Credentials, Careers and Resumes','Cycle 07',[
      'Professional profile hero','Career summary','Work experience','Education','Certifications','Skills','Professional timeline','Resume builder','Professional contact and actions','Search metadata']],
    ['P04','Professional Elements — Portfolios, Corporate Elements and Functional Pages','Cycle 09',[
      'Project cards','Case studies','Case study media','Methodology','Company profile','Company capabilities','Services','Products and catalogs','Client and partner showcases','Statistics and achievements','Team directory','Conversion cards','Functional integrations','Corporate template']],
    ['P05','Professional Elements — Multi-Page Profiles and Sliding Page Decks','Cycle 11',[
      'Page Deck data model','Child page management','Independent professional identities','Shared identity data','Page Deck navigation','Horizontal page transitions','Independent URLs','Browser navigation','Career-specific resumes','Analytics','Mobile behavior']],
    ['P06','Intelligent Creation — Guided Creation and Document-to-Page','Cycle 13',[
      'Page creation wizard','Goal selection','Guided content collection','Template recommendation','Automated page assembly','Document import','Document extraction','Content mapping','Multi-career document separation','Review and confirmation','Draft generation','Import failure handling']],
    ['P07','Custom Domain Purchasing, Connection and Hosting','Cycle 15',[
      'Domain architecture audit','Domain availability search','Domain purchasing','Domain management','Connect existing domains','Custom domain mapping','Custom-domain hosting','SSL provisioning','Domain routing','DNS management','Domain renewal','Domain transfer and ownership','Financial integration','Security and abuse prevention','Hosting scalability','Pricing and subscription rules']],
    ['P08','Intelligent Creation — AI Page Composer and Intelligent Optimization','Cycle 17',[
      'AI creation interface','Intent classification','Structured generation','Content writing','Layout recommendations','Theme recommendations','Existing page refinement','Multi-page generation','Content verification','Draft preview','Credit usage','Optimization']],
    ['P09','Interactivity — Functional Widgets and Dynamic Page Components','Cycle 19',[
      'Countdown','Tabs','Accordions','Forms','Booking','Dynamic statistics','Event widgets','QR and short-link widgets','Interactive galleries','Maps and location','Dynamic data connection','Security']],
    ['P10','Interactivity — Motion, Scroll Effects and Page Transitions','Cycle 22',[
      'Motion preset engine','Entrance effects','Typography effects','Hover effects','Scroll effects','Page Deck transitions','Cursor effects','Animation controls','Accessibility','Performance','Motion preview']],
    ['P11','Experience Builder — Visual Scene Composer and Advanced Page Editing','Cycle 25',[
      'Scene architecture','Visual editor','Drag-and-drop composition','Layout constraints','Scene backgrounds','Layer management','Interaction configuration','Animation timeline','Reusable templates','Reusable company branding','Responsive editor','Editor history','Publishing','Secure rendering']],
    ['P12','Premium Experiences — Cinematic, SVG, 3D and Immersive Experiences','Cycle 29',[
      'Cinematic storytelling','Interactive SVG','Animated characters','3D scene integration','Interactive product viewers','Virtual exhibitions','Interactive environments','Premium templates','Performance protection','Commercial controls','Analytics']]
  ];

  const timeline={P01:'after the current Pages stabilization work and before Event production hardening',P02:'between media infrastructure and Creator extraction work',P03:'between Contacts identity work and Creator profile expansion',P04:'between organization controls and campaign conversion work',P05:'after canonical Page records and before advanced navigation work',P06:'between document-processing foundations and AI automation',P07:'between payment-adapter hardening and enterprise operations',P08:'after the AI gateway and before campaign intelligence',P09:'between Events widgets and Flow integrations',P10:'after widget accessibility and before experience editing',P11:'between reusable templates and advanced publishing operations',P12:'after performance budgets, security gates and commercial controls'};
  const priorities={P01:'Critical',P02:'High',P03:'High',P04:'High',P05:'Critical',P06:'High',P07:'Critical',P08:'High',P09:'High',P10:'Medium',P11:'High',P12:'Low'};

  const tasks=[];
  milestones.forEach(([code,name,cycle,titles],milestoneIndex)=>titles.forEach((title,index)=>{
    const id=`${code}.${String(index+1).padStart(2,'0')}`;
    const objective=`Deliver ${title.toLowerCase()} as a production-ready part of ${name}, without weakening existing Pages behavior.`;
    tasks.push({
      id,title,train:'presence',trainCode:'B',trainName:'Presence',milestone:name,phaseName:`${cycle} · ${code}`,cycle,cycleOrder:3+milestoneIndex*2,
      objective,description:objective,userStory:`As a page owner, I want ${title.toLowerCase()} so that I can publish a credible, responsive experience without developer assistance.`,
      functional:`Implement the authoring, preview, persistence, publish and read paths required for ${title.toLowerCase()}.`,
      technical:'Use versioned contracts, progressive enhancement, deterministic rendering and backward-compatible migrations.',
      frontend:'Provide responsive desktop/mobile controls with loading, empty, validation, success and recovery states.',
      backend:'Validate ownership and state transitions server-side; keep publishing idempotent and observable.',
      database:'Define normalized ownership, ordering, versioning and soft-delete behavior; migrate existing records safely.',
      integrations:'Reuse identity, organizations, files/media, QR, short links, analytics, notifications, finance and provider adapters where applicable.',
      security:'Enforce workspace ownership, least privilege, CSRF protection, output escaping, upload validation and safe public rendering.',
      analytics:`Track authoring, preview, publish and public engagement events for ${title.toLowerCase()} with privacy-minimized identifiers.`,
      accessibility:'Meet WCAG 2.2 AA expectations for keyboard access, focus, semantics, contrast, reduced motion and responsive reflow.',
      errorStates:'Cover invalid input, permission denial, missing/deleted resources, provider failure, timeout, conflict, partial save and retry.',
      dependency:index===0?(code==='P01'?'Existing Pages audit and Release 0 stabilization':`${milestones[milestoneIndex-1][0]} acceptance gate`):`${code}.${String(index).padStart(2,'0')}`,
      timeline:timeline[code],priority:priorities[code],status:'To do',refs:`pages.md#${code.toLowerCase()}; XINNGPRDfull.md`,
      acceptance:`${title} works through authoring, preview, save, publish and public rendering where applicable; permissions, accessibility, analytics, failure recovery and regression tests pass.`,
      testing:'Unit, integration, ownership/permission, migration, responsive, accessibility, analytics and end-to-end publish tests.',
      files:'To be confirmed during task audit; likely Pages models/API, builder UI, public renderer, migrations, tests and documentation.',
      subtasks:[
        ['Contract and UX',`Document actors, states, responsive behavior and measurable acceptance for ${title.toLowerCase()}.`],
        ['Data and permissions',`Model persistence, ownership, validation, migration and audit behavior for ${title.toLowerCase()}.`],
        ['Build and integrate',`Implement the responsive authoring and rendering path and connect shared Xinng services.`],
        ['Failure and accessibility',`Implement empty, loading, error and recovery states; verify keyboard, screen-reader and reduced-motion behavior.`],
        ['Test and release',`Automate critical paths, verify analytics and security, document operations and capture release evidence.`]
      ].map((s,i)=>({id:`${id}-S${i+1}`,title:s[0],detail:s[1],done:false}))
    });
  }));

  window.XINNG_PAGES_ROADMAP={milestones,tasks};
})();
