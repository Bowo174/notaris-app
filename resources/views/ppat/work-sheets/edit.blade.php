@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])
@section('title', 'Lengkapi Lembar Kerja')
@section('content')
@php($isDeed = $processType === 'Akta')
<div class="mb-4">
    <a href="{{ ($staffMode ?? false) ? route('staff.work-sheets.index') : route('ppat.work-sheets.index') }}" class="small">← Kembali ke Lembar Kerja</a>
    <h1 class="h3 mt-2">Lengkapi Lembar Kerja</h1>
    <p class="text-muted">{{ $sheet->order?->client_name_snapshot }} · {{ $sheet->order?->title }}</p>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ ($staffMode ?? false) ? route('staff.work-sheets.update', ['workspace' => 'ppat', 'source' => $sheet->id]) : route('ppat.work-sheets.update', $sheet) }}" enctype="multipart/form-data" id="worksheet-form" novalidate>
    @csrf @method('PATCH')
    <input type="hidden" name="process_type" value="{{ $processType }}">
    <section class="card shadow-sm mb-4"><div class="card-body">
        @if ($isDeed)
        <details open><summary class="h5 font-weight-bold mb-3">Data Akta</summary>
            <div class="form-row"><div class="form-group col-md-4"><label>Tanggal akta</label><input type="date" class="form-control" name="deed_date" value="{{ old('deed_date', $sheet->deed_date?->format('Y-m-d')) }}"></div>
            <div class="form-group col-md-4"><label>Nomor akta</label><input class="form-control" name="deed_number" value="{{ old('deed_number', $sheet->deed_number) }}"></div>
            <div class="form-group col-md-4"><label for="service_id">Jenis akta</label><select class="form-control" id="service_id" name="service_id" required>
                @foreach($services as $service)<option value="{{ $service->id }}" @selected((string) old('service_id', $sheet->service_id ?? 'custom') === (string) $service->id)>{{ $service->code }} - {{ $service->name }}</option>@endforeach
                <option value="custom" @selected(old('service_id', $sheet->service_id ?? 'custom') === 'custom')>Jenis Akta lainnya</option>
            </select></div></div>
            <div class="form-group {{ old('service_id', $sheet->service_id ?? 'custom') === 'custom' ? '' : 'd-none' }}" id="custom-service-field"><label for="custom_service_name">Nama Jenis Akta lainnya</label><input class="form-control" id="custom_service_name" name="custom_service_name" maxlength="255" value="{{ old('custom_service_name', $sheet->service_id === null ? $sheet->service_name_snapshot : '') }}"></div>
            <div class="form-group"><label>Status Berkas Saat Ini</label><select class="form-control" name="file_status" required>@foreach(['Drafting', 'Sudah Ditandatangani', 'Cetak Salinan', 'Salinan dan sertifikat sudah diterima'] as $fileStatus)<option value="{{ $fileStatus }}" @selected(old('file_status', $sheet->file_status ?? 'Drafting') === $fileStatus)>{{ $fileStatus }}</option>@endforeach</select></div>
        </details>
        @else
        <details open><summary class="h5 font-weight-bold mb-3">Data Non-Akta</summary>
            <div class="form-group"><label for="process_request">Jenis Permohonan</label><select class="form-control" id="process_request" name="process_request" required>
                <option value="">Pilih jenis permohonan</option>
                @foreach ($nonAktaRequestTypes as $requestType)<option value="{{ $requestType }}" @selected(old('process_request', $sheet->service_name_snapshot) === $requestType)>{{ $requestType }}</option>@endforeach
            </select></div>
            <div class="form-group"><label>Status Berkas Saat Ini</label><select class="form-control" name="file_status" required>@foreach(['Drafting', 'Sudah Ditandatangani', 'Cetak Salinan', 'Salinan dan sertifikat sudah diterima'] as $fileStatus)<option value="{{ $fileStatus }}" @selected(old('file_status', $sheet->file_status ?? 'Drafting') === $fileStatus)>{{ $fileStatus }}</option>@endforeach</select></div>
        </details>
        @endif
    </div></section>
    <section class="card shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center"><h2 class="h5 font-weight-bold">{{ $isDeed ? 'Para Pihak' : 'Daftar Orang' }}</h2>@if ($isDeed)<button type="button" class="btn btn-sm btn-outline-primary" id="add-party">+ Tambah pihak</button>@endif</div>
        <p class="small text-muted mb-3">{{ $isDeed ? 'Maksimal 4 orang untuk setiap pihak.' : 'Tambahkan orang yang terkait dengan permohonan ini.' }}</p>
        <div id="parties"></div>
    </div></section>
    <section class="card shadow-sm mb-4"><div class="card-body">
        <details open><summary class="h5 font-weight-bold mb-3">Sertipikat dan Pajak</summary>
            <div class="form-group"><label>Data sertipikat</label><textarea class="form-control" name="certificate_details" rows="3">{{ old('certificate_details', $sheet->certificate_details) }}</textarea></div>
            <div class="form-group"><label>Letak Tanah dan Bangunan</label><textarea class="form-control" name="land_location" rows="2">{{ old('land_location', $sheet->land_location) }}</textarea></div>
            @if ($invoiceData['has_invoice'])<div class="alert alert-info py-2">Luas, NJOP, nilai transaksi, PPh, dan BPHTB diambil dari Invoice pemesanan ini.</div>@endif
            <div class="form-row"><div class="form-group col-md-6"><label>Luas Tanah (m²)</label><input type="number" min="0" step="any" inputmode="decimal" class="form-control area-input" name="land_area" value="{{ old('land_area', $invoiceData['has_invoice'] ? $invoiceData['land_area'] : $sheet->land_area) }}" @readonly($invoiceData['has_invoice'])></div>
            <div class="form-group col-md-6"><label>Luas Bangunan (BGN) (m²)</label><input type="number" min="0" step="any" inputmode="decimal" class="form-control area-input" name="building_area" value="{{ old('building_area', $invoiceData['has_invoice'] ? $invoiceData['building_area'] : $sheet->building_area) }}" @readonly($invoiceData['has_invoice'])></div></div>
            @if ($invoiceData['has_invoice'])<div class="form-row"><div class="form-group col-md-6"><label>NJOP tanah / m² (Rp)</label><input class="form-control" value="{{ number_format((int) $invoiceData['land_njop_rate'], 0, ',', '.') }}" readonly></div><div class="form-group col-md-6"><label>NJOP bangunan / m² (Rp)</label><input class="form-control" value="{{ number_format((int) $invoiceData['building_njop_rate'], 0, ',', '.') }}" readonly></div></div>@endif
            <div class="form-row"><div class="form-group col-md-6"><label>Nilai transaksi (Rp)</label><input class="form-control money-input" name="transaction_value" value="{{ old('transaction_value', $invoiceData['has_invoice'] ? $invoiceData['transaction_value'] : $sheet->transaction_value) }}" @readonly($invoiceData['has_invoice'])></div>
            <div class="form-group col-md-6"><label>Nomor PBB (NOP)</label><input class="form-control" name="pbb_amount" id="pbb_amount" maxlength="24" placeholder="00.00.000.000.000-0000.0" value="{{ old('pbb_amount', $sheet->pbb_amount) }}"><small class="form-text text-muted">Format: 00.00.000.000.000-0000.0</small></div>
            <div class="form-group col-md-6"><label>Tanggal BPHTB</label><input type="date" class="form-control" name="bphtb_date" value="{{ old('bphtb_date', $sheet->bphtb_date?->format('Y-m-d')) }}"></div>
            <div class="form-group col-md-6"><label>BPHTB (Rp)</label><input class="form-control money-input" name="bphtb_amount" value="{{ old('bphtb_amount', $invoiceData['has_invoice'] ? $invoiceData['bphtb_amount'] : $sheet->bphtb_amount) }}" @readonly($invoiceData['has_invoice'])></div>
            <div class="form-group col-md-6"><label>Tanggal PPh</label><input type="date" class="form-control" name="pph_date" value="{{ old('pph_date', $sheet->pph_date?->format('Y-m-d')) }}"></div>
            <div class="form-group col-md-6"><label>PPh (Rp)</label><input class="form-control money-input" name="pph_amount" value="{{ old('pph_amount', $invoiceData['has_invoice'] ? $invoiceData['pph_amount'] : $sheet->pph_amount) }}" @readonly($invoiceData['has_invoice'])></div></div>
        </details>
    </div></section>
    <section class="card shadow-sm mb-4"><div class="card-body"><h2 class="h5 font-weight-bold">Berkas lainnya</h2>
        <div id="existing-other-files" class="mb-3"></div>
        <div id="other-documents"></div><button type="button" class="btn btn-sm btn-outline-primary" id="add-other-file">+ Tambah berkas lainnya</button>
        <small class="d-block text-muted mt-2">PDF, DOC, atau DOCX; maksimal 10 MB per file dan 20 file per penyimpanan. Simpan untuk melanjutkan unggahan berikutnya.</small>
    </div></section>
    @if ($staffMode ?? false)<div class="custom-control custom-checkbox mb-3"><input class="custom-control-input" type="checkbox" id="staff-validation-confirmed" name="staff_validation_confirmed" value="1" required><label class="custom-control-label" for="staff-validation-confirmed">Saya sudah memeriksa data dan siap mengirimkannya ke Lembar Kerja PPAT.</label></div>@endif
    <button class="btn btn-primary mb-4" type="submit"><i class="fas fa-save mr-1"></i>{{ ($staffMode ?? false) ? 'Validasi & Kirim ke PPAT' : 'Simpan lembar kerja' }}</button>
</form>
<div class="person-drawer-backdrop" id="drawer-backdrop"></div><aside class="person-drawer" id="person-drawer" aria-label="Dokumen pihak">
    <div class="d-flex justify-content-between align-items-center mb-4"><h2 class="h5 mb-0" id="drawer-title">Dokumen pihak</h2><button type="button" class="btn btn-sm btn-light" id="close-drawer" aria-label="Tutup">✕</button></div>
    <div id="person-documents"></div><button type="button" class="btn btn-outline-primary btn-block mb-3" id="add-person-file">+ Tambah berkas</button>
    <button type="button" class="btn btn-primary btn-block" id="save-person-documents"><i class="fas fa-save mr-1"></i>Simpan dokumen</button>
    <p class="small text-muted mt-3">PDF, DOC, atau DOCX; maksimal 10 MB per file. Maksimal 20 file per penyimpanan, dapat dilanjutkan dengan penyimpanan berikutnya.</p>
</aside>
<style>
.person-drawer{position:fixed;z-index:1051;top:0;right:0;width:min(440px,92vw);height:100vh;background:#fff;box-shadow:-8px 0 28px #0002;padding:1.5rem;overflow:auto;transform:translateX(105%);transition:transform .25s ease}.person-drawer.open{transform:translateX(0)}
.person-drawer-backdrop{position:fixed;z-index:1050;inset:0;background:#0006;opacity:0;visibility:hidden;transition:.25s}.person-drawer-backdrop.open{opacity:1;visibility:visible}
.party-card{border:1px solid #dee2e6;border-radius:.35rem;padding:1rem;margin-bottom:1rem}.person-card{background:#f8f9fc;border:1px solid #e3e6f0;border-radius:.35rem;padding:1rem;margin:.75rem 0}
</style>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(() => {
 const isDeed=@json($isDeed),maxPeople=isDeed?4:50;
 if(isDeed){const serviceSelect=document.getElementById('service_id'),customServiceField=document.getElementById('custom-service-field'),customServiceName=document.getElementById('custom_service_name');const toggleCustomService=()=>{const custom=serviceSelect.value==='custom';customServiceField.classList.toggle('d-none',!custom);customServiceName.required=custom};serviceSelect.addEventListener('change',toggleCustomService);toggleCustomService()}
 const root=document.getElementById('parties'), sheet=@json($sheet), old=@json(old('parties'));
 const existingFiles=sheet.files||[];
 const legacy=p=>!p?[]:(p.people||[p]);
 const legacyInitial=[{people:legacy(sheet.party_one)},{people:legacy(sheet.party_two)}];
 const isAjb=/\bAJB\b|AKTA\s+JUAL\s+BELI/i.test(sheet.service_name_snapshot||'');
 const ajbInitial=isDeed&&isAjb?[{people:[{name:sheet.order?.seller_name||''}]},{people:[{name:sheet.order?.buyer_name||''}]}]:legacyInitial;
 const rawInitial=old||sheet.parties||ajbInitial;
 const initial=isDeed?rawInitial:[{people:rawInitial.flatMap(group=>legacy(group))}];
 let partyCount=0,docCount=0,activePerson=null;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 const staffMode=@json($staffMode ?? false),fileUrl=id=>`${@json(($staffMode ?? false) ? url('/staff/lembar-kerja/berkas/ppat') : url('/ppat/lembar-kerja/berkas'))}/${encodeURIComponent(id)}`;
 function addManagedFile(container,file,prepend=false){
  const item=document.createElement('div');item.className='border rounded p-2 mb-2 d-flex flex-wrap align-items-center justify-content-between';item.dataset.fileId=file.id;
  const info=document.createElement('a');info.className='mr-3';info.href=fileUrl(file.id);if(String(file.original_name||'').toLowerCase().endsWith('.pdf')){info.dataset.pdfPreview='';info.dataset.pdfPreviewTitle=file.label||file.original_name||'Pratinjau PDF'}else{info.target='_blank';info.rel='noopener'}
  const label=document.createElement('strong');label.className='d-block managed-file-label';label.textContent=file.label||'';
  const original=document.createElement('small');original.className='text-muted d-block managed-file-original';original.textContent=file.original_name||'';info.append(label,original);
  const actions=document.createElement('span');actions.className='btn-group btn-group-sm'+(staffMode?' d-none':'');
  const rename=document.createElement('button');rename.type='button';rename.className='btn btn-outline-primary js-rename-sheet-file';rename.title='Ubah nama berkas';rename.setAttribute('aria-label','Ubah nama berkas');rename.innerHTML='<i class="fas fa-pen" aria-hidden="true"></i>';
  const remove=document.createElement('button');remove.type='button';remove.className='btn btn-outline-danger js-delete-sheet-file';remove.title='Hapus berkas';remove.setAttribute('aria-label','Hapus berkas');remove.innerHTML='<i class="fas fa-trash" aria-hidden="true"></i>';
  actions.append(rename,remove);item.append(info,actions);prepend?container.prepend(item):container.append(item);return item;
 }
 function updatePartyFileCache(fileId,label,originalName,remove=false){
  root.querySelectorAll('.person-card').forEach(card=>{
   const docs=JSON.parse(card.dataset.saved||'[]');const updated=remove?docs.filter(file=>String(file.id)!==String(fileId)):docs.map(file=>String(file.id)===String(fileId)?{...file,label,original_name:originalName}:file);
   if(updated.length!==docs.length||docs.some(file=>String(file.id)===String(fileId))){card.dataset.saved=JSON.stringify(updated);card.querySelector('.doc-count').textContent=`${updated.length} berkas tersimpan`}
  });
 }
 const existingOtherFiles=document.getElementById('existing-other-files');
 existingFiles.filter(file=>file.category==='other').forEach(file=>addManagedFile(existingOtherFiles,file));
 document.addEventListener('click',async event=>{
  const renameButton=event.target.closest('.js-rename-sheet-file');
  const deleteButton=event.target.closest('.js-delete-sheet-file');
  if(!renameButton&&!deleteButton)return;
  const button=renameButton||deleteButton,item=button.closest('[data-file-id]'),fileId=item.dataset.fileId;
  if(renameButton){
   const result=await Swal.fire({title:'Ubah nama berkas',html:'<label for="rename-file-label">Nama/keterangan berkas</label><input id="rename-file-label" class="swal2-input" maxlength="255"><label for="rename-file-original">Nama file saat diunduh</label><input id="rename-file-original" class="swal2-input" maxlength="255">',footer:'Ekstensi file harus tetap sama (contoh: .pdf).',showCancelButton:true,confirmButtonText:'Simpan',cancelButtonText:'Batal',didOpen:popup=>{popup.querySelector('#rename-file-label').value=item.querySelector('.managed-file-label').textContent;popup.querySelector('#rename-file-original').value=item.querySelector('.managed-file-original').textContent},preConfirm:()=>{const label=Swal.getPopup().querySelector('#rename-file-label').value.trim(),original_name=Swal.getPopup().querySelector('#rename-file-original').value.trim();if(!label||!original_name)return Swal.showValidationMessage('Kedua nama wajib diisi.');return{label,original_name}}});
   if(!result.isConfirmed)return;
   button.disabled=true;
   try{const response=await fetch(fileUrl(fileId),{method:'PATCH',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(result.value)});const data=await response.json();if(!response.ok)throw new Error(Object.values(data.errors||{}).flat().join(' · ')||data.message||'Nama berkas gagal diperbarui.');item.querySelector('.managed-file-label').textContent=data.label;item.querySelector('.managed-file-original').textContent=data.original_name;updatePartyFileCache(fileId,data.label,data.original_name);Swal.fire({icon:'success',title:'Tersimpan',text:data.message,timer:1500,showConfirmButton:false})}catch(error){Swal.fire({icon:'error',title:'Gagal mengubah nama',text:error.message})}finally{button.disabled=false}
   return;
  }
  const confirmation=await Swal.fire({icon:'warning',title:'Hapus berkas?',text:`Berkas "${item.querySelector('.managed-file-label').textContent}" akan dihapus permanen.`,showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#c0392b'});
  if(!confirmation.isConfirmed)return;
  button.disabled=true;
  try{const response=await fetch(fileUrl(fileId),{method:'DELETE',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});const data=await response.json();if(!response.ok)throw new Error(data.message||'Berkas gagal dihapus.');item.remove();updatePartyFileCache(fileId,'','',true);Swal.fire({icon:'success',title:'Terhapus',text:data.message,timer:1500,showConfirmButton:false})}catch(error){Swal.fire({icon:'error',title:'Gagal menghapus',text:error.message});button.disabled=false}
 });
 function addPerson(container, partyIndex, data={}) {if(container.querySelectorAll('.person-card').length>=maxPeople)return;const i=container.querySelectorAll('.person-card').length, card=document.createElement('div');card.className='person-card';
 card.innerHTML=`<div class="d-flex justify-content-between"><strong>Orang ${i+1}</strong><button type="button" class="btn btn-sm btn-link text-danger remove-person">Hapus</button></div><div class="form-row mt-2">
 <div class="form-group col-md-4"><label>Jenis</label><select class="form-control" name="parties[${partyIndex}][people][${i}][type]"><option value="">Pilih jenis</option><option value="perorangan">Perorangan</option><option value="badan_usaha">Badan usaha / badan hukum</option><option value="lembaga_non_ahu">Lembaga / badan non AHU</option></select></div>
 <div class="form-group col-md-8"><label>Nama</label><input class="form-control" name="parties[${partyIndex}][people][${i}][name]" value="${esc(data.name)}"></div>
 <div class="form-group col-md-6 person-birth-place"><label>Tempat lahir</label><input class="form-control" name="parties[${partyIndex}][people][${i}][birth_place]" value="${esc(data.birth_place||data.birth_info)}"></div><div class="form-group col-md-6 person-birth-date"><label>Tanggal lahir</label><input type="date" class="form-control" name="parties[${partyIndex}][people][${i}][birth_date]" value="${esc(data.birth_date)}"></div>
 <div class="form-group col-md-6 person-establishment-document"><label>SK Pendirian/Perubahan</label><input class="form-control" name="parties[${partyIndex}][people][${i}][establishment_document]" value="${esc(data.establishment_document)}"></div><div class="form-group col-md-6 person-establishment-date"><label>Tanggal Pendirian / Perubahan</label><input type="date" class="form-control" name="parties[${partyIndex}][people][${i}][establishment_date]" value="${esc(data.establishment_date)}"></div><div class="form-group col-md-6 person-business-license"><label>NIB / perizinan lainnya</label><input class="form-control business-license-input" name="parties[${partyIndex}][people][${i}][business_license]" value="${esc(data.business_license)}" maxlength="15"></div>
 <div class="form-group col-md-6"><label>NIK / nomor identitas</label><input class="form-control identity-input" name="parties[${partyIndex}][people][${i}][identity]" value="${esc(data.identity)}" inputmode="numeric" maxlength="16" pattern="[0-9]{1,16}" title="NIK harus berupa angka dan maksimal 16 digit"></div><div class="form-group col-md-6"><label>Alamat</label><input class="form-control" name="parties[${partyIndex}][people][${i}][address]" value="${esc(data.address)}"></div></div>
 <button type="button" class="btn btn-sm btn-outline-secondary person-docs ${staffMode?'d-none':''}">Lengkapi dokumen</button> <span class="small text-muted doc-count">${(data.documents||[]).length} berkas tersimpan</span>`;
  card.querySelector('select').value=data.type||'';card.querySelector('.identity-input').addEventListener('input',e=>{e.target.value=e.target.value.replace(/\D/g,'').slice(0,16)});card.querySelector('.business-license-input').addEventListener('input',e=>{e.target.value=e.target.value.slice(0,15)});const togglePersonFields=()=>{const legal=['badan_usaha','lembaga_non_ahu'].includes(card.querySelector('select').value);card.querySelector('.person-birth-place').classList.toggle('d-none',legal);card.querySelector('.person-birth-date').classList.toggle('d-none',legal);card.querySelector('.person-establishment-document').classList.toggle('d-none',!legal);card.querySelector('.person-establishment-date').classList.toggle('d-none',!legal);card.querySelector('.person-business-license').classList.toggle('d-none',!legal)};card.querySelector('select').addEventListener('change',togglePersonFields);togglePersonFields();card.dataset.party=partyIndex;card.dataset.person=i;card.dataset.saved=JSON.stringify(data.documents||[]);card.querySelector('.remove-person').onclick=()=>{card.remove();container.dispatchEvent(new Event('peoplechange'))};card.querySelector('.person-docs').onclick=()=>openDrawer(card);container.append(card); }
 function addParty(data={}) {const pi=partyCount++, section=document.createElement('div');section.className='party-card';const groupLabel=isDeed?`Pihak ${pi+1}`:'Daftar Orang';section.innerHTML=`<div class="d-flex justify-content-between"><h3 class="h6 mb-3">${groupLabel}</h3>${isDeed?'<button type="button" class="btn btn-sm btn-link text-danger remove-party">Hapus pihak</button>':''}</div><div class="people"></div><button type="button" class="btn btn-sm btn-outline-secondary add-person">+ Tambah orang</button><span class="small text-muted ml-2 person-limit d-none">${isDeed?'Maksimal 4 orang per pihak.':'Batas 50 orang tercapai.'}</span>`;const people=section.querySelector('.people'),addPersonButton=section.querySelector('.add-person'),limitMessage=section.querySelector('.person-limit'),updatePersonLimit=()=>{const reached=people.querySelectorAll('.person-card').length>=maxPeople;addPersonButton.disabled=reached;limitMessage.classList.toggle('d-none',!reached)};(data.people||[]).slice(0,maxPeople).forEach((p,personIndex)=>{p.documents=existingFiles.filter(f=>f.category===`party_${pi}_person_${personIndex}`);addPerson(people,pi,p)});addPersonButton.onclick=()=>{addPerson(people,pi);updatePersonLimit()};people.addEventListener('peoplechange',updatePersonLimit);section.querySelector('.remove-party')?.addEventListener('click',()=>section.remove());root.append(section);updatePersonLimit(); }
 initial.forEach(addParty);document.getElementById('add-party')?.addEventListener('click',()=>addParty({people:[{}]}));
 document.querySelectorAll('.money-input').forEach(input=>{input.value=input.value?new Intl.NumberFormat('id-ID').format(input.value):'';input.addEventListener('input',()=>{const n=input.value.replace(/\D/g,'');input.value=n?new Intl.NumberFormat('id-ID').format(n):''})});
 const pbb=document.getElementById('pbb_amount');pbb.addEventListener('input',()=>{const digits=pbb.value.replace(/\D/g,'').slice(0,18);const parts=[digits.slice(0,2),digits.slice(2,4),digits.slice(4,7),digits.slice(7,10),digits.slice(10,13),digits.slice(13,17),digits.slice(17,18)].filter(Boolean);let formatted=parts.slice(0,5).join('.');if(parts.length>5)formatted+='-'+parts[5];if(parts.length>6)formatted+='.'+parts[6];pbb.value=formatted});
 const worksheetForm=document.getElementById('worksheet-form');
 const notifyInvalid=message=>Swal.fire({icon:'warning',title:'Periksa data lembar kerja',text:message});
 const validUpload=file=>/\.(pdf|doc|docx)$/i.test(file.name)&&file.size<=10*1024*1024;
 worksheetForm.addEventListener('submit',event=>{
  const files=[...worksheetForm.querySelectorAll('#other-documents input[type="file"]')].filter(input=>input.files.length);
  const invalidFile=files.find(input=>!validUpload(input.files[0]));
  const incompleteFile=files.find(input=>!input.closest('.border').querySelector('input[name$="[label]"]').value.trim());
  const completion=worksheetForm.querySelector('[name="file_status"]').value!=='Drafting';
  const partyGroups=[...root.querySelectorAll('.party-card')];
  const people=partyGroups.flatMap(group=>[...group.querySelectorAll('.person-card')]);
  const invalidIdentity=people.find(person=>{const value=person.querySelector('.identity-input').value;return value&&!/^\d{1,16}$/.test(value)});
  const invalidBusinessLicense=people.find(person=>person.querySelector('.business-license-input').value.length>15);
  const invalidArea=[...worksheetForm.querySelectorAll('.area-input')].find(input=>input.value!==''&&(!Number.isFinite(Number(input.value))||Number(input.value)<0));
  let issue=invalidFile?`${invalidFile.files[0].name}: format harus PDF, DOC, atau DOCX dan ukuran maksimal 10 MB.`:
   files.length>20?'Maksimal 20 berkas lainnya dalam satu kali penyimpanan.':
   incompleteFile?'Isi nama berkas untuk setiap file yang dipilih.':
   invalidIdentity?'NIK / nomor identitas harus berupa angka dan maksimal 16 digit.':
   invalidBusinessLicense?'NIB / perizinan lainnya maksimal 15 karakter.':
   invalidArea?'Luas tanah dan bangunan harus berupa angka nol atau lebih.':
   pbb.value&&!/^\d{2}\.\d{2}\.\d{3}\.\d{3}\.\d{3}-\d{4}\.\d$/.test(pbb.value)?'Nomor PBB harus menggunakan format 00.00.000.000.000-0000.0.':null;
  if(!issue&&completion){
   if(isDeed&&(!worksheetForm.elements.deed_date.value||!worksheetForm.elements.deed_number.value.trim()))issue='Tanggal dan nomor akta wajib diisi sebelum status dinyatakan lengkap.';
   else if((isDeed?partyGroups.length<2:people.length<1)||people.some(person=>!person.querySelector('[name$="[name]"]').value.trim()))issue='Lengkapi nama dan data para pihak sebelum status dinyatakan lengkap.';
   else if(!worksheetForm.elements.certificate_details.value.trim()||!worksheetForm.elements.land_location.value.trim())issue='Data sertipikat dan letak tanah wajib diisi sebelum status dinyatakan lengkap.';
  }
  if(!issue&&!worksheetForm.checkValidity())issue='Periksa kembali isian yang wajib diisi atau format datanya.';
  if(issue){event.preventDefault();notifyInvalid(issue);const target=invalidFile||incompleteFile||invalidIdentity||invalidBusinessLicense||worksheetForm.querySelector(':invalid');target?.scrollIntoView({behavior:'smooth',block:'center'});target?.focus({preventScroll:true});return}
  document.querySelectorAll('.money-input').forEach(input=>input.value=input.value.replace(/\D/g,''));
 });
 function openDrawer(card){activePerson=card;document.getElementById('drawer-title').textContent=`Dokumen ${card.querySelector('strong').textContent} · Pihak ${Number(card.dataset.party)+1}`;const box=document.getElementById('person-documents');if(box.dataset.owner!==`${card.dataset.party}-${card.dataset.person}`){box.innerHTML='';JSON.parse(card.dataset.saved||'[]').forEach(file=>addManagedFile(box,file));box.dataset.owner=`${card.dataset.party}-${card.dataset.person}`;box.dataset.next=0}document.getElementById('person-drawer').classList.add('open');document.getElementById('drawer-backdrop').classList.add('open')}
 function closeDrawer(){document.getElementById('person-drawer').classList.remove('open');document.getElementById('drawer-backdrop').classList.remove('open')}
 document.getElementById('close-drawer').onclick=closeDrawer;document.getElementById('drawer-backdrop').onclick=closeDrawer;
   document.getElementById('add-person-file').onclick=()=>{const box=document.getElementById('person-documents');if(box.querySelectorAll('.pending-person-file').length>=20){Swal.fire({icon:'info',title:'Batas unggahan tercapai',text:'Maksimal 20 file per penyimpanan. Simpan file yang sudah dipilih untuk melanjutkan unggahan.'});return}const n=Number(box.dataset.next||0),row=document.createElement('div');row.className='border rounded p-3 mb-2 pending-person-file';row.innerHTML=`<div class="form-group"><label>Nama file</label><input required type="text" class="form-control"></div><div class="form-group"><label>Upload file</label><input required type="file" accept=".pdf,.doc,.docx" class="form-control-file"></div><button type="button" class="btn btn-sm btn-link text-danger">Hapus</button>`;row.querySelector('button').onclick=()=>row.remove();box.append(row);box.dataset.next=n+1;};
   document.getElementById('save-person-documents').onclick=async()=>{
    const box=document.getElementById('person-documents'),button=document.getElementById('save-person-documents'),rows=[...box.querySelectorAll('.pending-person-file')];
    if(!rows.length){closeDrawer();return}
    const invalidRow=rows.find(row=>{const file=row.querySelector('input[type=file]').files[0];return !row.querySelector('input[type=text]').value.trim()||!file||!validUpload(file)});
    if(rows.length>20||invalidRow){notifyInvalid(rows.length>20?'Maksimal 20 file per penyimpanan.':'Isi nama, pilih file PDF/DOC/DOCX, dan pastikan ukurannya maksimal 10 MB untuk setiap dokumen.');(invalidRow||rows[20])?.scrollIntoView({behavior:'smooth',block:'center'});return}
    const body=new FormData();body.append('party_index',activePerson.dataset.party);body.append('person_index',activePerson.dataset.person);
    rows.forEach((row,index)=>{body.append(`documents[${index}][label]`,row.querySelector('input[type=text]').value);body.append(`documents[${index}][file]`,row.querySelector('input[type=file]').files[0])});
    button.disabled=true;button.textContent='Menyimpan...';
    try{const response=await fetch(@json(route('ppat.work-sheets.person-documents.store',$sheet)),{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body});const result=await response.json();if(!response.ok)throw new Error(Object.values(result.errors||{}).flat().join(' · ')||result.message||'Dokumen gagal disimpan.');
     result.files.forEach(file=>{addManagedFile(box,file,true);const saved=JSON.parse(activePerson.dataset.saved||'[]');saved.push(file);activePerson.dataset.saved=JSON.stringify(saved)});
     rows.forEach(row=>row.remove());activePerson.querySelector('.doc-count').textContent=`${JSON.parse(activePerson.dataset.saved).length} berkas tersimpan`;
    }catch(error){Swal.fire({icon:'error',title:'Gagal mengunggah dokumen',text:error.message})}finally{button.disabled=false;button.innerHTML='<i class="fas fa-save mr-1"></i>Simpan dokumen'}
   };
 let otherIndex=0;document.getElementById('add-other-file').onclick=()=>{const box=document.getElementById('other-documents');if(box.children.length>=20){alert('Maksimal 20 file per penyimpanan. Simpan lembar kerja untuk melanjutkan unggahan.');return}const n=otherIndex++,row=document.createElement('div');row.className='border rounded p-3 mb-2';row.innerHTML=`<div class="form-group"><label>Nama berkas</label><input required class="form-control" name="documents[${n}][label]"></div><div class="form-group"><label>File</label><input required type="file" accept=".pdf,.doc,.docx" class="form-control-file" name="documents[${n}][file]"></div><button type="button" class="btn btn-sm btn-link text-danger">Hapus</button>`;row.querySelector('button').onclick=()=>row.remove();box.append(row)};
})();
</script>
@endsection
