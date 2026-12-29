(() => {
    const form = document.getElementById('borrowing-form');
    if (!form) return;

    const availability = JSON.parse(document.getElementById('borrowing-data').textContent);
    const room = form.elements.ruangan;
    const participants = form.elements.jumlah_peserta;
    const summary = document.getElementById('booking-review');
    const errorSummary = document.getElementById('booking-errors');
    const equipment = Array.from(form.querySelectorAll('[data-equipment]'));
    const submit = form.querySelector('[type="submit"]');
    const send = document.getElementById('send-booking');
    const letter = form.elements.sarpras_letter;
    let pendingCheck = null;
    let firstInvalid = null;

    function showError(field, message) {
        document.getElementById('error-' + field.id).textContent = message;
        field.setAttribute('aria-invalid', 'true');
        firstInvalid ??= field;
    }

    function resetErrors() {
        pendingCheck?.abort('changed');
        for (const field of form.querySelectorAll('[aria-invalid]')) field.removeAttribute('aria-invalid');
        for (const error of form.querySelectorAll('.auth-error')) error.textContent = '';
        errorSummary.hidden = true;
        firstInvalid = null;
    }

    function updateRoom() {
        const selected = room.selectedOptions[0];
        const hasRoom = room.value !== '';
        participants.required = hasRoom;
        participants.disabled = !hasRoom;
        document.getElementById('participant-field').hidden = !hasRoom;
        document.getElementById('room-info').textContent = hasRoom
            ? 'Fasilitas bawaan meliputi ' + (selected.dataset.facilities || 'informasi fasilitas belum tercatat') + (availability.checkUrl ? '. Jadwal akan dicek ulang saat kamu memeriksa pengajuan.' : '')
            : 'Pilih tanpa ruangan jika hanya memerlukan sarana tambahan.';
        const details = document.getElementById('room-details');
        details.hidden = !hasRoom;
        if (hasRoom) updateDetails();
        else details.removeAttribute('href');
    }

    function updateLetter() {
        const required = room.selectedOptions[0].dataset.manager === 'BAAK'
            && equipment.some(field => !field.disabled && Number(field.value) > 0);
        if (letter) {
            document.getElementById('sarpras-field').hidden = !required;
            letter.disabled = !required;
            letter.required = required;
        } else {
            document.getElementById('guest-letter-note').hidden = !required;
        }
    }

    function updateDetails() {
        if (!room.value) return;
        const url = new URL(room.selectedOptions[0].dataset.details);
        if (form.elements.tanggal.value) url.searchParams.set('tanggal', form.elements.tanggal.value);
        document.getElementById('room-details').href = url.href;
    }

    async function checkSchedule(date, start, end) {
        const url = new URL(availability.checkUrl);
        url.search = new URLSearchParams({
            ruangan: room.value, tanggal: date, jam_mulai: start, jam_selesai: end,
            jumlah_peserta: participants.value,
        });
        const check = new AbortController();
        const timer = setTimeout(() => check.abort(), 10000);
        pendingCheck = check;
        submit.disabled = true;
        submit.textContent = 'Memeriksa jadwal…';
        try {
            const response = await fetch(url, {
                signal: check.signal, cache: 'no-store', headers: { Accept: 'application/json' },
            });
            if (!response.ok) return 'error';
            const result = await response.json();
            return check.signal.aborted ? 'changed' : result.status;
        } catch {
            return check.signal.reason === 'changed' ? 'changed' : 'error';
        } finally {
            clearTimeout(timer);
            pendingCheck = null;
            submit.disabled = false;
            submit.textContent = 'Periksa pengajuan';
        }
    }

    room.addEventListener('change', updateRoom);
    form.elements.tanggal.addEventListener('change', updateDetails);
    form.addEventListener('input', updateLetter);
    form.addEventListener('change', updateLetter);
    form.addEventListener('input', resetErrors);
    form.addEventListener('change', resetErrors);

    form.addEventListener('submit', async (event) => {
        if (event.submitter === send && !summary.hidden && !send.disabled) {
            send.disabled = true;
            send.textContent = 'Memproses…';
            return;
        }
        event.preventDefault();
        if (pendingCheck || !summary.hidden) return;
        resetErrors();
        const fields = form.querySelectorAll('input:not([type="hidden"]), textarea, select');
        for (const field of fields) {
            if (field.disabled) continue;
            if (field === letter && field.required && !field.files.length) {
                showError(field, 'Lampirkan surat peminjaman sarana untuk Sarpras dalam format PDF.');
            } else if (field.validity.badInput || (field.required && !field.value.trim())) {
                showError(field, 'Lengkapi isian ini dengan nilai yang valid.');
            } else if (field.type === 'email' && field.validity.typeMismatch) {
                showError(field, 'Masukkan alamat email yang valid.');
            } else if (field.type === 'number' && (field.validity.stepMismatch || field.validity.rangeUnderflow)) {
                showError(field, 'Masukkan jumlah dalam bilangan bulat sesuai batas minimum.');
            } else if (field.hasAttribute('data-equipment') && field.validity.rangeOverflow) {
                showError(field, 'Stok tidak cukup. Stok tercatat ' + field.max + ' ' + field.dataset.unit + '.');
            }
        }

        const start = form.elements.jam_mulai;
        const end = form.elements.jam_selesai;
        if (start.value && start.value < availability.opensAt) showError(start, 'Jam mulai paling awal 08.00 WIB.');
        if (end.value && end.value > availability.closesAt) showError(end, 'Jam selesai paling akhir 17.00 WIB.');
        if (start.value && end.value && end.value <= start.value) showError(end, 'Jam selesai harus setelah jam mulai.');

        const selectedEquipment = equipment.filter(field => !field.disabled && Number(field.value) > 0);
        if (!room.value && selectedEquipment.length === 0) showError(room, 'Pilih ruangan atau tambahkan minimal satu sarana.');

        if (room.value && participants.value && Number(participants.value) > Number(room.selectedOptions[0].dataset.capacity)) {
            showError(participants, 'Kapasitas ruangan tidak cukup untuk jumlah peserta.');
        }

        const date = form.elements.tanggal;
        if (!availability.checkUrl && room.value && date.value && start.value && end.value && !firstInvalid) {
            const day = new Date(date.value + 'T00:00:00Z').getUTCDay() || 7;
            const selectedRoom = availability.weeklyRooms[day]?.find(entry => entry.slug === room.value);
            if (!selectedRoom || room.selectedOptions[0].dataset.scheduleKnown === 'false') {
                showError(room, 'Jadwal ruangan ini belum tercatat. Mohon konfirmasi kepada pengelola.');
            } else if (!selectedRoom.slots.some(slot => start.value >= slot.start && end.value <= slot.end)) {
                showError(room, 'Jadwal bentrok. Pilih waktu atau ruangan lain.');
            }
        }

        const files = [];
        for (const field of [form.elements.attachment, letter]) {
            if (!field || field.disabled || !field.files.length) continue;
            const file = field.files[0];
            if (!/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')) {
                showError(field, 'Pilih dokumen berformat PDF.');
            } else if (file.size > Number(form.dataset.pdfLimit)) {
                showError(field, 'Ukuran dokumen melebihi batas yang tertera.');
            }
            files.push([field === letter ? 'Surat Sarpras' : 'Surat permohonan', file.name]);
        }

        if (room.value && availability.checkUrl && !firstInvalid) {
            const status = await checkSchedule(date.value, start.value, end.value);
            if (status === 'changed') return;
            if (status === 'unknown') {
                showError(room, 'Jadwal ruangan ini belum tercatat. Mohon konfirmasi kepada pengelola.');
            } else if (status === 'conflict') {
                showError(room, 'Jadwal bentrok. Pilih waktu atau ruangan lain.');
            } else if (status === 'unavailable') {
                showError(room, 'Ruangan sudah tidak dapat dipinjam. Pilih ruangan lain.');
            } else if (status === 'capacity') {
                showError(participants, 'Kapasitas ruangan tidak cukup untuk jumlah peserta.');
            } else if (status !== 'available') {
                showError(room, 'Jadwal belum dapat dipastikan. Periksa kembali pengajuan.');
            }
        }

        if (firstInvalid) {
            errorSummary.hidden = false;
            firstInvalid.focus();
            return;
        }

        const details = document.getElementById('review-values');
        details.replaceChildren();
        const equipmentText = selectedEquipment.map(field => field.dataset.label + ' - ' + field.value + ' ' + field.dataset.unit).join('\n');
        const rows = [
            ['Penanggung jawab', form.elements.borrower_name.value],
            ['Program studi / unit / organisasi', form.elements.unit.value],
            ['Kontak', form.elements.email.value + ' / ' + form.elements.phone.value],
            ['Kegiatan', form.elements.event_name.value],
            ['Tujuan', form.elements.purpose.value],
            ['Tanggal', new Intl.DateTimeFormat('id-ID', { dateStyle: 'full', timeZone: 'UTC' }).format(new Date(date.value + 'T00:00:00Z'))],
            ['Waktu', start.value.replace(':', '.') + '-' + end.value.replace(':', '.') + ' WIB'],
            ['Ruangan', room.selectedOptions[0].text],
            ['Sarana tambahan', equipmentText || 'Tanpa sarana tambahan'],
            ...files,
            ['Catatan', form.elements.notes.value.trim() || '-'],
        ];
        if (room.value) rows.splice(8, 0, ['Peserta', participants.value + ' orang']);
        for (const [label, value] of rows) {
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = label;
            description.textContent = value;
            details.append(term, description);
        }
        form.hidden = true;
        summary.hidden = false;
        summary.focus();
        summary.scrollIntoView({ block: 'start' });
    });

    document.getElementById('edit-booking').addEventListener('click', () => {
        summary.hidden = true;
        document.getElementById('review-values').replaceChildren();
        form.hidden = false;
        form.elements.borrower_name.focus();
    });

    window.addEventListener('pageshow', () => {
        updateRoom();
        updateLetter();
        if (send.disabled) {
            send.disabled = false;
            send.textContent = form.elements.attachment ? 'Kirim pengajuan' : 'Masuk untuk melanjutkan';
        }
    });
    updateRoom();
    updateLetter();
    submit.disabled = false;
})();
