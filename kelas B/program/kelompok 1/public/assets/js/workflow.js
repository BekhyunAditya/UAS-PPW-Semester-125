window.MatraWorkflow = (() => {
    const U = MatraUI;
    function render(container, page) {
        const view = document.createElement("section");
        view.className = "live-data";
        view.dataset.workflowPage = page;
        container.append(view);
        const admin = MatraAuth.user.role === "ADMIN";
        const context = admin ? "ADMIN" : "PJ";

        if (page === "cari") { MatraRooms.mountSearch(view, {privateView: true, context: "PJ"}); return; }
        if (page === "kalender") {
            if (admin) {
                MatraExtras.calendar(view);
            } else {
                const intro = document.createElement("p");
                intro.className = "dash-keterangan";
                intro.textContent = "Kalender mingguan menampilkan jadwal publik yang disetujui. Klik jadwal atau Lihat ruang untuk membuka detail di dalam Dashboard PJ.";
                view.append(intro);
                MatraRooms.mountCalendar(view, {context: "PJ"});
            }
            return;
        }
        if (page === "detail-ruang") { MatraRooms.mountDetail(view, {context}); return; }
        if (page === "aktivitas") { MatraExtras.audit(view); return; }
        if (page === "password") { MatraExtras.password(view); return; }
        if (["lapor","laporan","operasional"].includes(page)) {
            view.innerHTML = `<section class="dash-panel"><h2>Fitur belum tersedia</h2><p>Pelaporan, penutupan ruang, dan pemindahan alokasi memerlukan kesepakatan alur serta penyimpanan data tambahan. Halaman ini tidak mencatat perubahan atau menampilkan data simulasi.</p><p>Gunakan menu jadwal, konfirmasi, master data, atau pengajuan untuk fitur yang sudah terhubung.</p></section>`;
            return;
        }
        view.innerHTML = `<p data-workflow-feedback role="status" aria-live="polite"></p><div class="dash-baris-tombol live-toolbar">${U.button("Perbarui data","refresh")}${page === "jadwal" ? U.button("Tambah jadwal mingguan","schedule-create","",true) : ""}</div><div data-workflow-filter></div><div data-workflow-results aria-busy="true"></div><div data-workflow-pagination></div>`;
        const feedback = view.querySelector("[data-workflow-feedback]");
        const results = view.querySelector("[data-workflow-results]");
        const pagination = view.querySelector("[data-workflow-pagination]");
        const filters = view.querySelector("[data-workflow-filter]");
        let pageNumber = 1, sequence = 0, records = [], opening = false;
        let query = {from:U.today(),to:U.addDays(U.today(),6),status:"",room_code:""};
        if (page === "antrean" || page === "pengajuan") query={status:admin ? "PENDING" : "",date:""};

        function slotRows(slots, actions = false) {
            return slots.map(slot=>[
                U.escape(slot.room_code), `${U.escape(slot.subject_name)}<small>${U.escape(slot.subject_code)}</small>`, U.interval(slot), U.badge(slot.status),
                actions ? `<div class="master-actions">${slot.can_confirm ? U.button("Konfirmasi","confirm",slot.id,true) : ""}${slot.can_release ? U.button("Lepas ruangan","release",slot.id) : ""}${!slot.can_confirm && !slot.can_release ? "Tidak ada tindakan untuk status/waktu ini" : ""}</div><small>Tenggat: ${U.escape(U.stamp(slot.confirmation_deadline))}</small>` : slot.confirmation_deadline ? `Tenggat: ${U.escape(U.stamp(slot.confirmation_deadline))}` : "",
            ]);
        }
        function bookingRows(bookings) {
            return bookings.map(booking=>[
                `#${booking.id}<small>${U.escape(U.stamp(booking.created_at))}</small>`,
                `${U.escape(booking.subject_name)}${admin ? `<small>PJ: ${U.escape(booking.requester?.name)}</small>` : ""}`,
                U.escape(booking.occurrence.room_code), U.interval(booking.occurrence), U.badge(booking.status),
                `<div class="master-actions">${U.button("Detail","booking-detail",booking.id)}${booking.can_approve ? U.button("Setujui","approve",booking.id,true) : ""}${booking.can_reject ? U.button("Tolak","reject",booking.id) : ""}${booking.can_cancel ? U.button("Batalkan","cancel",booking.id) : ""}</div>`,
            ]);
        }
        function metric(label, value) {
            return `<section class="dash-statistik-kartu"><div><p class="dash-statistik-judul">${U.escape(label)}</p><p class="dash-statistik-angka">${Number(value)}</p></div></section>`;
        }
        async function load() {
            const requestNumber = ++sequence;
            results.setAttribute("aria-busy","true");
            results.innerHTML = '<p role="status">Memuat data dari server...</p>';
            pagination.replaceChildren();
            try {
                let endpoint;
                if (page === "beranda") endpoint="/api/dashboard";
                else if (page === "jadwal") endpoint=U.query("/api/academic-schedules",{page:pageNumber});
                else if (["konfirmasi","monitor"].includes(page)) endpoint=U.query("/api/occurrences",{...query,page:pageNumber});
                else if (["antrean","pengajuan"].includes(page)) endpoint=U.query("/api/booking-requests",{...query,page:pageNumber});
                else if (page === "ajukan") { await bookingForm(requestNumber); return; }
                else throw new Error("Halaman belum tersedia.");
                const response=await MatraAuth.request(endpoint);
                if (!view.isConnected || requestNumber !== sequence) return;
                if (page === "beranda") {
                    const data=response.data;
                    const stats=admin ? [["Ruangan terdata",data.rooms_count],["Pola jadwal",data.schedules_count],["Slot tersedia hari ini",data.available_today],["Dipesan, belum mulai hari ini",data.reserved_today],["Sedang berlangsung hari ini",data.in_progress_today],["Pengajuan menunggu",data.pending_bookings]] : [["Perlu konfirmasi",data.to_confirm_count],["Pengajuan menunggu",data.pending_bookings],["Total pengajuan saya",data.total_bookings]];
                    results.innerHTML=`<h2 class="dash-judul-besar">Selamat datang, ${U.escape(MatraAuth.user.name)}</h2><p class="dash-keterangan">Diperbarui ${U.escape(U.stamp(response.meta.server_time))}</p><div class="dash-statistik">${stats.map(([label,value])=>metric(label,value)).join("")}</div><div class="dash-baris-tombol">${admin?'<a class="dash-tombol-utama" href="#antrean">Periksa pengajuan</a><a class="dash-tombol-garis" href="#jadwal">Kelola jadwal</a><a class="dash-tombol-garis" href="#kalender">Buka kalender</a>':'<a class="dash-tombol-utama" href="#konfirmasi">Konfirmasi & pelepasan</a><a class="dash-tombol-garis" href="#cari">Cari slot tersedia</a><a class="dash-tombol-garis" href="#kalender">Lihat kalender</a>'}</div>${admin?"":`<section class="dash-panel"><h2>Pertemuan yang perlu dikonfirmasi</h2><p class="dash-keterangan">Menampilkan hingga 10 pertemuan. Angka ringkasan menghitung seluruh pertemuan yang memerlukan konfirmasi.</p>${U.table(["Ruang","Mata kuliah","Waktu","Status","Tindakan"],slotRows(data.to_confirm,true),"Tidak ada pertemuan yang menunggu konfirmasi. Pertemuan terkonfirmasi dapat dilihat pada menu Konfirmasi & Pelepasan.")}</section><section class="dash-panel"><h2>Pengajuan terbaru</h2>${U.table(["Nomor","Mata kuliah","Ruang","Waktu","Status","Tindakan"],bookingRows(data.recent_bookings),"Anda belum mengajukan peminjaman. Cari slot tersedia untuk membuat pengajuan.")}</section>`}`;
                } else if (page === "jadwal") {
                    records=response.data;
                    results.innerHTML=U.table(["Mata kuliah","Dosen","Ruang","Hari / waktu","Periode","Pertemuan","Status / tindakan"],records.map(schedule=>[
                        `${U.escape(schedule.subject_name)}<small>${U.escape(schedule.subject_code)}</small>`,U.escape(schedule.lecturer_name),U.escape(schedule.room_code),`${U.days[schedule.day_of_week]}<small>${U.time(schedule.start_time)}–${U.time(schedule.end_time)} WIB</small>`,`${U.escape(schedule.effective_from)} sampai ${U.escape(schedule.effective_to)}`,String(schedule.occurrences_count), schedule.cancelled_at ? `${U.badge("CANCELLED")}<small>${U.escape(schedule.cancellation_reason)}</small>` : schedule.effective_to < U.today() ? U.badge("COMPLETED") : U.button("Batalkan jadwal","schedule-cancel",schedule.id),
                    ]),"Belum ada jadwal akademik. Siapkan mata kuliah, dosen, dan ruang, lalu pilih Tambah jadwal mingguan.");
                } else if (["konfirmasi","monitor"].includes(page)) {
                    records=response.data;
                    results.innerHTML=U.table(["Ruang","Mata kuliah / kegiatan","Tanggal dan waktu","Status",admin ? "Informasi" : "Tindakan"],slotRows(records,!admin),admin ? "Belum ada pertemuan pada filter ini. Buat jadwal akademik atau ubah filter." : "Tidak ada pertemuan yang sesuai. Periksa periode penugasan pada Identitas & Akses atau ubah filter tanggal.");
                } else {
                    records=response.data;
                    results.innerHTML=U.table(["Nomor / diterima","Mata kuliah","Ruang","Waktu","Status","Tindakan"],bookingRows(records),"Belum ada pengajuan pada filter ini. Ubah status/tanggal atau ajukan slot melalui pencarian ruang.");
                }
                if (page !== "beranda") U.pager(pagination,response,next=>{pageNumber=next;load();});
            } catch(error) {
                if (!view.isConnected || requestNumber !== sequence) return;
                results.innerHTML=`<p role="alert">${U.escape(U.error(error))}</p>${U.button("Muat ulang data","refresh")}`;
            } finally {
                if (requestNumber === sequence) results.setAttribute("aria-busy","false");
            }
        }

        async function createSchedule() {
            const [subjects,lecturers,rooms]=await Promise.all([U.all('/api/subjects'),U.all('/api/lecturers'),U.all('/api/rooms')]);
            if (!view.isConnected) return;
            if (!subjects.length || !lecturers.length || !rooms.length) throw new Error("Siapkan minimal satu mata kuliah, dosen, dan ruang pada menu master data terlebih dahulu.");
            const body=U.select("subject_code","Mata kuliah",[["","Pilih mata kuliah"],...subjects.map(s=>[s.subject_code,`${s.subject_code} · ${s.name}`])],"","required")+
                U.select("lecturer_code","Dosen",[["","Pilih dosen"],...lecturers.map(l=>[l.lecturer_code,l.name])],"","required")+
                U.select("room_code","Ruangan",[["","Pilih ruang"],...rooms.map(r=>[r.room_code,r.room_code])],"","required")+
                U.select("day_of_week","Hari perkuliahan",U.days.slice(1).map((day,i)=>[i+1,day]),1,"required")+
                U.field("start_time","Mulai (WIB)","","time","required")+U.field("end_time","Selesai (WIB)","","time","required")+
                U.field("effective_from","Mulai periode",U.today(),"date",`required min="${U.today()}"`)+U.field("effective_to","Akhir periode",U.addDays(U.today(),28),"date","required")+`<div class="penuh"><p data-schedule-summary></p><label><input name="checked_schedule" type="checkbox" required> Saya telah memeriksa hari, jam, ruangan, dosen dan periode.</label></div>`;
            const dialog=U.dialog("Tambah jadwal mingguan",body,"Buat jadwal dan pertemuan",async values=>{
                if (values.end_time <= values.start_time) throw new Error("Waktu selesai harus setelah waktu mulai (WIB).");
                if (values.effective_to < values.effective_from) throw new Error("Tanggal akhir periode harus sama atau setelah mulai periode.");
                const response=await MatraAuth.request('/api/academic-schedules',{method:"POST",body:{...Object.fromEntries(Object.entries(values).filter(([key])=>key!=="checked_schedule")),day_of_week:Number(values.day_of_week)}});
                feedback.textContent=`Jadwal dibuat dengan ${response.data.occurrences_count} pertemuan. Tenggat konfirmasi setiap pertemuan adalah H-1 pukul 23:59:59 WIB.`;
                await load();
            },"Pola mingguan menghasilkan pertemuan pada setiap hari yang cocok dalam periode. Ruang atau dosen yang berbenturan akan ditolak server.");
            const from=dialog.querySelector('[name="effective_from"]'),to=dialog.querySelector('[name="effective_to"]');
            const st=dialog.querySelector('[name="start_time"]'),en=dialog.querySelector('[name="end_time"]');
            const form=dialog.querySelector("form");
            const alertBox=form.querySelector('[role="alert"]');
            const sync=()=>{
                U.validateDateRange(from, to, 365, alertBox);
                U.validateTimeRange(st, en, alertBox);
                const d=form.elements;
                const summary=dialog.querySelector("[data-schedule-summary]");
                summary.textContent=`Pratinjau: ${d.subject_code.selectedOptions[0]?.text || ""} · ${d.lecturer_code.selectedOptions[0]?.text || ""} · ${d.room_code.value || "pilih ruang"} · ${U.days[Number(d.day_of_week.value)]} · ${d.start_time.value || "--:--"}–${d.end_time.value || "--:--"} WIB · ${from.value} sampai ${to.value}`;
            };
            sync();
            form.addEventListener("change",event=>{if(event.target.name!=="checked_schedule"){form.elements.checked_schedule.checked=false;sync();}});
            form.addEventListener("input",sync);
        }

        async function changeOccurrence(id, action) {
            U.dialog(action === "confirm" ? "Konfirmasi penggunaan" : "Lepas ruangan",`<div class="penuh"><p>Pertemuan #${Number(id)}. ${action === "confirm" ? "Ruangan akan dipertahankan untuk mata kuliah Anda." : "Lepaskan hanya jika ruangan pertemuan ini tidak akan dipakai. PJ lain dapat mengajukan slot sampai jam mulai, dengan batas pemakaian tetap mengikuti jam selesai asal."}</p></div>`,action === "confirm" ? "Konfirmasi penggunaan" : "Ya, lepas ruangan",async()=>{
                await MatraAuth.request(`/api/occurrences/${Number(id)}/${action}`,{method:"PATCH"});
                feedback.textContent=action === "confirm" ? "Pertemuan berhasil dikonfirmasi." : "Ruangan berhasil dilepas dan tersedia untuk diajukan PJ lain.";
                await load();
            });
        }

        async function bookingForm(requestNumber) {
            const params=new URLSearchParams(location.search);
            const id=params.get("occurrence");
            if (!id && params.get("room")) { await freeBookingForm(params, requestNumber); return; }
            if (!/^\d+$/.test(id || "")) {
                results.innerHTML=`${U.empty("Pilih ruang kosong atau slot yang dilepas melalui pencarian ruang.")}<div class="dash-baris-tombol"><a class="dash-tombol-utama" href="#cari">Cari slot tersedia</a><a class="dash-tombol-garis" href="#kalender">Lihat kalender</a></div>`;
                return;
            }
            const [response,assignments]=await Promise.all([MatraAuth.request('/api/public/occurrences/'+id),U.all('/api/my-assignments')]);
            if (!view.isConnected || requestNumber !== sequence) return;
            const slot=response.data;
            if (!slot.bookable) {
                results.innerHTML=`${U.badge(slot.status)}${U.empty("Slot ini sudah tidak dapat diajukan. Status mungkin berubah atau waktu mulai sudah tiba.")}<a class="dash-tombol-utama" href="#cari">Cari slot lain</a>`;
                return;
            }
            const choices=new Map(assignments.filter(a=>a.effective_from<=slot.occurrence_date && (!a.effective_to || a.effective_to>=slot.occurrence_date)).map(a=>[a.subject_code,a.subject?.name || a.subject_code]));
            results.innerHTML=`<section class="dash-panel"><h2>Slot #${slot.id}: ${U.escape(slot.room_code)}</h2><p>${U.escape(U.date(slot.occurrence_date))}, ${U.time(slot.start_time)}–${U.time(slot.end_time)} WIB</p><p class="dash-keterangan">Pengajuan memakai seluruh interval slot ini. Slot tetap AVAILABLE sampai Admin menyetujui salah satu pengajuan.</p>${choices.size ? `<form class="dash-form live-form" data-booking-form>${U.select("subject_code","Mata kuliah yang menggunakan",[["","Pilih mata kuliah"],...choices],"","required")}<div class="master-field penuh"><label for="live-purpose">Tujuan penggunaan</label><textarea id="live-purpose" name="purpose" required maxlength="1000" rows="4"></textarea></div><p class="penuh master-error" role="alert"></p><div class="dash-baris-tombol penuh"><button class="dash-tombol-utama" type="submit">Kirim pengajuan</button><a class="dash-tombol-garis" href="#cari">Kembali ke pencarian</a></div></form>` : U.empty("Anda belum memiliki penugasan mata kuliah yang berlaku pada tanggal slot ini. Hubungi Admin untuk menetapkan atau memperbarui periode penugasan.")}</section>`;
            const form=results.querySelector("form");
            if (form) U.bindForm(form,async values=>{
                const booking=await MatraAuth.request('/api/booking-requests',{method:"POST",body:{...values,occurrence_id:Number(id)}});
                if (!view.isConnected) return;
                results.innerHTML=`<section class="dash-panel"><h2>Pengajuan #${booking.data.id} terkirim</h2><p role="status">Menunggu keputusan Admin. Pengajuan ini belum menjadi reservasi.</p><a class="dash-tombol-utama" href="#pengajuan">Lihat pengajuan saya</a></section>`;
            }, {savingLabel: "Mengirim..."});
        }

        async function freeBookingForm(params, requestNumber) {
            const roomCode=params.get("room"), date=params.get("date"), start=params.get("start"), end=params.get("end");
            if (!/^\d{4}-\d{2}-\d{2}$/.test(date || "") || !/^\d{2}:\d{2}$/.test(start || "") || !/^\d{2}:\d{2}$/.test(end || "") || start>=end || !(Date.parse(date+"T"+start+":00+07:00")>Date.now())) {
                results.innerHTML=U.empty("Pilih interval waktu mendatang yang valid.")+'<a href="#cari" class="dash-tombol-utama">Cari ruang</a>';return;
            }
            const [room,slots,assignments]=await Promise.all([MatraAuth.request('/api/public/rooms/'+encodeURIComponent(roomCode)),U.all('/api/public/occurrences',{room_code:roomCode,date,start_time:start,end_time:end}),U.all('/api/my-assignments')]);
            if (!view.isConnected || requestNumber!==sequence) return;
            if (slots.length) { results.innerHTML=U.empty("Interval ini telah memiliki jadwal atau peminjaman. Pilih kembali ruang atau slot yang dilepas.")+'<a href="#cari" class="dash-tombol-utama">Cari ruang</a>';return; }
            const choices=new Map(assignments.filter(a=>a.effective_from<=date && (!a.effective_to || a.effective_to>=date)).map(a=>[a.subject_code,a.subject?.name || a.subject_code]));
            results.innerHTML=`<section class="dash-panel"><h2>Ruang kosong: ${U.escape(room.data.room_code)}</h2><p>${U.escape(U.date(date))}, ${U.escape(start)}–${U.escape(end)} WIB</p><p>Pengajuan belum menjadi reservasi hingga disetujui Admin.</p>${choices.size ? `<form class="dash-form live-form">${U.select("subject_code","Mata kuliah",[["","Pilih mata kuliah"],...choices],"","required")}<div class="master-field penuh"><label for="live-purpose">Tujuan penggunaan</label><textarea id="live-purpose" name="purpose" required maxlength="1000" rows="4"></textarea></div><p class="penuh master-error" role="alert"></p><div class="dash-baris-tombol penuh"><button class="dash-tombol-utama" type="submit">Kirim pengajuan</button><a class="dash-tombol-garis" href="#cari">Kembali ke pencarian</a></div></form>` : U.empty("Tidak ada penugasan PJ aktif pada tanggal ini.")}</section>`;
            const form=results.querySelector("form");
            if(form) U.bindForm(form,async values=>{
                const response=await MatraAuth.request('/api/booking-requests',{method:"POST",body:{...values,room_code:roomCode,occurrence_date:date,start_time:start,end_time:end}});
                if(view.isConnected) results.innerHTML=`<section class="dash-panel"><h2>Pengajuan #${Number(response.data.id)} terkirim</h2><p>Menunggu keputusan Admin.</p><a class="dash-tombol-utama" href="#pengajuan">Lihat pengajuan saya</a></section>`;
            }, {savingLabel: "Mengirim..."});
        }

        async function cancelSchedule(id) {
            const schedule=records.find(item=>String(item.id)===String(id));
            const {data}=await MatraAuth.request('/api/academic-schedules/'+Number(id)+'/cancellation');
            if(!view.isConnected || !schedule) return;
            if(!data.future || data.blocked) { feedback.textContent=`Pembatalan tidak tersedia: ${data.future} pertemuan mendatang, ${data.blocked} memiliki klaim atau pengajuan aktif.`; return; }
            U.dialog("Batalkan alokasi jadwal",`<div class="penuh"><p><strong>${U.escape(schedule.subject_name)}</strong> · ${U.escape(schedule.room_code)}</p><p>${U.escape(schedule.effective_from)} sampai ${U.escape(schedule.effective_to)}</p><p>${Number(data.future)} pertemuan mendatang dibatalkan; ${Number(data.past)} pertemuan lain tetap tersimpan.</p></div><div class="master-field penuh"><label for="live-reason">Alasan kesalahan input</label><textarea id="live-reason" name="reason" required maxlength="1000" rows="3"></textarea></div>`,"Batalkan jadwal",async values=>{
                await MatraAuth.request('/api/academic-schedules/'+Number(id)+'/cancel',{method:"PATCH",body:values});feedback.textContent="Jadwal dibatalkan; riwayat dipertahankan.";await load();
            },"Gunakan hanya untuk memperbaiki kesalahan alokasi Admin. Perubahan kelas sehari-hari ditangani PJ.");
        }

        async function bookingAction(id,action) {
            const response=await MatraAuth.request('/api/booking-requests/'+Number(id));
            if (!view.isConnected) return;
            const booking=response.data;
            const info=`<div class="penuh"><p><strong>${U.escape(booking.subject_name)}</strong>, ruang ${U.escape(booking.occurrence.room_code)}</p><p>${U.escape(U.date(booking.occurrence.occurrence_date))}, ${U.time(booking.occurrence.start_time)}–${U.time(booking.occurrence.end_time)} WIB</p><p>Tujuan: ${U.escape(booking.purpose)}</p><p>Status: ${U.badge(booking.status)}</p><p>Catatan keputusan: ${U.escape(booking.rejection_reason || "Belum ada catatan")}</p><p>Diproses: ${U.escape(U.stamp(booking.reviewed_at))}</p></div>`;
            if (action === "booking-detail") {
                const dialog=document.getElementById('dialogDashboard');
                dialog.setAttribute('aria-labelledby','live-dialog-title');
                dialog.oncancel=null;
                dialog.innerHTML=`<h2 id="live-dialog-title">Pengajuan #${booking.id}</h2>${info}<button class="dash-tombol-garis" type="button" data-detail-close>Tutup</button>`;
                dialog.querySelector('[data-detail-close]').onclick=()=>dialog.close();dialog.showModal();return;
            }
            if (!(action === "approve" ? booking.can_approve : action === "cancel" ? booking.can_cancel : booking.can_reject)) {
                feedback.textContent="Pengajuan sudah berubah atau slot tidak lagi dapat disetujui. Daftar telah diperbarui.";
                await load();return;
            }
            const reason=action === "cancel" ? `<p class="penuh">Batalkan pengajuan yang masih menunggu keputusan. Pengajuan yang telah disetujui tidak dapat dibatalkan melalui tombol ini.</p>` : action === "reject" ? '<div class="master-field penuh"><label for="live-rejection_reason">Alasan penolakan</label><textarea id="live-rejection_reason" name="rejection_reason" required maxlength="1000" rows="4"></textarea></div>' : '<p class="penuh">Persetujuan menetapkan slot sebagai RESERVED dan menolak seluruh pengajuan PENDING lain pada interval ruangan yang bertabrakan.</p>';
            U.dialog(`${action === "approve" ? "Setujui" : action === "cancel" ? "Batalkan" : "Tolak"} pengajuan #${booking.id}`,info+reason,action === "approve" ? "Setujui pengajuan" : action === "cancel" ? "Batalkan pengajuan" : "Tolak pengajuan",async values=>{
                await MatraAuth.request(`/api/booking-requests/${booking.id}/${action}`,{method:"PATCH",body:action === "reject" ? values : {}});
                feedback.textContent="Keputusan pengajuan berhasil disimpan.";
                await load();
            });
        }

        if (["konfirmasi","monitor"].includes(page)) {
            filters.innerHTML=`<form class="dash-form live-form">${U.field("from","Dari tanggal (WIB)",query.from,"date","required")}${U.field("to","Sampai tanggal (WIB)",query.to,"date","required")}${U.select("status","Status",[["","Semua status"],...Object.entries(U.labels).filter(([key])=>!["PENDING","APPROVED","REJECTED"].includes(key))])}<p class="penuh master-error" role="alert"></p><div class="penuh"><button class="dash-tombol-utama" type="submit">Terapkan filter</button></div></form><p class="dash-keterangan">Maksimal 31 hari per pencarian. Konfirmasi sampai H-1 pukul 23:59:59 WIB. Pelepasan juga diizinkan setelah konfirmasi, termasuk hari H sebelum jam mulai.</p>`;
            const filterForm = filters.querySelector("form");
            const filterAlert = filterForm.querySelector('[role="alert"]');
            const fromEl = filterForm.elements.namedItem("from");
            const toEl = filterForm.elements.namedItem("to");
            const checkRange = () => U.validateDateRange(fromEl, toEl, 30, filterAlert);
            fromEl.addEventListener("change", checkRange);
            toEl.addEventListener("change", checkRange);
            checkRange();
            U.bindForm(filterForm,async values=>{
                if (!checkRange()) throw new Error(toEl.validationMessage || "Rentang tanggal tidak valid.");
                query=values;pageNumber=1;await load();
            }, {savingLabel: "Memuat..."});
        } else if (["antrean","pengajuan"].includes(page)) {
            filters.innerHTML=`<form class="dash-form live-form">${U.select("status","Status",[["","Semua status"],["PENDING","Menunggu keputusan"],["APPROVED","Disetujui"],["REJECTED","Ditolak"],["CANCELLED","Dibatalkan"]],query.status)}${U.field("date","Tanggal penggunaan (opsional)","","date")}<p class="penuh master-error" role="alert"></p><div class="penuh"><button class="dash-tombol-utama" type="submit">Terapkan filter</button></div></form><p class="dash-keterangan">Antrean PENDING diurutkan berdasarkan waktu penerimaan. Keputusan persetujuan tetap ditentukan Admin dan diperiksa ulang oleh server.</p>`;
            U.bindForm(filters.querySelector("form"),async values=>{query=values;pageNumber=1;await load();}, {savingLabel: "Memuat..."});
        }
        view.addEventListener("click",async event=>{
            const button=event.target.closest('[data-live-action]');
            if (!button || button.disabled || opening) return;
            const {liveAction:action,id}=button.dataset;
            if (action === "refresh") {load();return;}
            opening=true;button.disabled=true;feedback.textContent="";
            try {
                if (action === "schedule-create") await createSchedule();
                else if (action === "schedule-cancel") await cancelSchedule(id);
                else if (["confirm","release"].includes(action)) await changeOccurrence(id,action);
                else await bookingAction(id,action);
            } catch(error) { feedback.textContent=U.error(error); }
            finally {opening=false;button.disabled=false;}
        });
        load();
        if (["konfirmasi","monitor"].includes(page)) {
            const timer=setInterval(()=>{
                if(!view.isConnected){clearInterval(timer);return;}
                if(!document.hidden && !document.getElementById("dialogDashboard").open && !opening && results.getAttribute("aria-busy")!=="true") load();
            },30000);
        }
    }
    return {render};
})();
