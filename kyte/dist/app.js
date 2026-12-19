const states = ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','FCT Abuja','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
const zones = {southwest:['Lagos','Ogun','Oyo','Osun','Ondo','Ekiti'],southeast:['Abia','Anambra','Ebonyi','Enugu','Imo'],southsouth:['Akwa Ibom','Bayelsa','Cross River','Delta','Edo','Rivers'],northcentral:['Benue','FCT Abuja','Kogi','Kwara','Nasarawa','Niger','Plateau'],northeast:['Adamawa','Bauchi','Borno','Gombe','Taraba','Yobe'],northwest:['Jigawa','Kaduna','Kano','Katsina','Kebbi','Sokoto','Zamfara']};
const $ = (selector) => document.querySelector(selector);
const origin = $('#origin'), destination = $('#destination');

states.forEach(state => {
  origin.add(new Option(state, state));
  destination.add(new Option(state, state));
});
origin.value = 'Lagos'; destination.value = 'Ogun';

const presets = {small:[1,20,15,10],medium:[5,40,30,25],large:[15,70,50,45]};
document.querySelectorAll('input[name="size"]').forEach(radio => radio.addEventListener('change', () => {
  const values = presets[radio.value];
  ['#weight','#length','#width','#height'].forEach((id,index) => $(id).value = values[index]);
}));

$('#swapRoute').addEventListener('click', () => {
  const current = origin.value; origin.value = destination.value; destination.value = current;
});

function zoneOf(state){ return Object.keys(zones).find(zone => zones[zone].includes(state)); }
function money(amount){ return new Intl.NumberFormat('en-NG',{style:'currency',currency:'NGN',maximumFractionDigits:0}).format(amount).replace('NGN','₦').replace(/\s/g,''); }

$('#quoteForm').addEventListener('submit', event => {
  event.preventDefault();
  const error = $('#formError'); error.textContent = '';
  if(!origin.value || !destination.value){ error.textContent = 'Choose both pickup and delivery states.'; return; }
  if(origin.value === destination.value){ error.textContent = 'For this demo, choose two different states.'; return; }
  const weight = Number($('#weight').value), length = Number($('#length').value), width = Number($('#width').value), height = Number($('#height').value);
  if([weight,length,width,height].some(value => !value || value <= 0)){ error.textContent = 'Enter valid package measurements.'; return; }
  const sameZone = zoneOf(origin.value) === zoneOf(destination.value);
  const routeBase = sameZone ? 3000 : 5200;
  const volumetricWeight = (length * width * height) / 5000;
  const billableWeight = Math.max(weight, volumetricWeight);
  const size = document.querySelector('input[name="size"]:checked').value;
  const sizeFee = {small:0,medium:850,large:1900}[size];
  const total = Math.max(3000, Math.round((routeBase + Math.max(0,billableWeight - 1) * 230 + sizeFee) / 100) * 100);
  $('#estimatePrice').textContent = money(total);
  $('#estimateRoute').textContent = `${origin.value} → ${destination.value}`;
  $('#estimatePackage').textContent = `${size[0].toUpperCase()+size.slice(1)} · ${weight} kg`;
  $('#estimateTime').textContent = sameZone ? '1–2 business days' : '2–4 business days';
  $('#resultCard').classList.add('show');
});

function closeResult(){ $('#resultCard').classList.remove('show'); }
$('#closeResult').addEventListener('click', closeResult);
$('#doneButton').addEventListener('click', closeResult);
