document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.classList.add('js-motion');

    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach(function (item) {
            revealObserver.observe(item);
        });
    } else {
        revealItems.forEach(function (item) {
            item.classList.add('is-visible');
        });
    }

    const siteNavbar = document.querySelector('.site-navbar');
    if (siteNavbar) {
        function updateNavbar() {
            siteNavbar.classList.toggle('is-scrolled', window.scrollY > 16);
        }
        window.addEventListener('scroll', updateNavbar, { passive: true });
        updateNavbar();

        const navbarCollapse = document.getElementById('mainNav');
        document.querySelectorAll('#mainNav .nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (navbarCollapse && window.innerWidth < 992 && window.bootstrap) {
                    bootstrap.Collapse.getOrCreateInstance(navbarCollapse, { toggle: false }).hide();
                }
            });
        });
    }

    const printButton = document.getElementById('printRegistration');
    if (printButton) {
        printButton.addEventListener('click', function () {
            window.print();
        });
    }

    const form = document.getElementById('formPendaftaran');
    if (!form) return;

    const namaInput = document.getElementById('nama_lengkap');
    const namaPreview = document.getElementById('previewNama');
    const nisnInput = document.getElementById('nisn');
    const nisnFeedback = document.getElementById('nisnFeedback');
    const jurusanInput = document.getElementById('jurusan');
    const jurusanInfo = document.getElementById('jurusanInfo');
    const genderFeedback = document.getElementById('genderFeedback');
    const setujuKirim = document.getElementById('setujuKirim');
    const confirmGrid = document.getElementById('confirmGrid');
    const modalElement = document.getElementById('konfirmasiModal');
    const konfirmasiModal = modalElement ? new bootstrap.Modal(modalElement) : null;

    const jurusanDescriptions = {
        RPL: {
            title: 'Rekayasa Perangkat Lunak',
            text: 'Fokus pada pemrograman, pengembangan website, aplikasi, dan basis data.'
        },
        TKJ: {
            title: 'Teknik Komputer dan Jaringan',
            text: 'Fokus pada jaringan komputer, perangkat keras, server, dan administrasi jaringan.'
        }
    };

    // ONINPUT: preview nama lengkap secara langsung.
    namaInput.addEventListener('input', function () {
        namaPreview.textContent = this.value.trim() || 'Nama Calon Siswa';
    });

    // ONKEYUP: indikator validitas NISN secara langsung.
    function updateNisnIndicator() {
        const value = nisnInput.value;
        nisnInput.value = value.replace(/\D/g, '').slice(0, 10);

        if (nisnInput.value.length === 10) {
            nisnInput.classList.remove('is-invalid');
            nisnInput.classList.add('is-valid');
            nisnFeedback.className = 'form-text text-success';
            nisnFeedback.textContent = 'NISN valid: 10 digit angka.';
        } else if (nisnInput.value.length > 0) {
            nisnInput.classList.remove('is-valid');
            nisnInput.classList.add('is-invalid');
            nisnFeedback.className = 'form-text text-danger';
            nisnFeedback.textContent = `NISN belum lengkap: ${nisnInput.value.length}/10 digit.`;
        } else {
            nisnInput.classList.remove('is-valid', 'is-invalid');
            nisnFeedback.className = 'form-text';
            nisnFeedback.textContent = 'Masukkan tepat 10 digit angka.';
        }
    }
    nisnInput.addEventListener('keyup', updateNisnIndicator);

    // ONCHANGE: tampilkan informasi jurusan yang dipilih.
    function updateJurusanInfo() {
        const selected = jurusanDescriptions[jurusanInput.value];
        if (selected) {
            jurusanInfo.innerHTML = `<strong>${selected.title}</strong><p>${selected.text}</p>`;
        } else {
            jurusanInfo.textContent = 'Pilih jurusan untuk melihat informasi.';
        }
    }
    jurusanInput.addEventListener('change', updateJurusanInfo);

    function validateForm() {
        let valid = true;
        form.querySelectorAll('.is-invalid').forEach(function (element) {
            element.classList.remove('is-invalid');
        });

        if (!namaInput.value.trim()) {
            namaInput.classList.add('is-invalid');
            valid = false;
        }
        if (!/^\d{10}$/.test(nisnInput.value)) {
            nisnInput.classList.add('is-invalid');
            valid = false;
        }

        const requiredFields = ['tempat_lahir', 'tanggal_lahir', 'alamat', 'asal_sekolah', 'no_hp'];
        requiredFields.forEach(function (id) {
            const element = document.getElementById(id);
            if (!element.value.trim()) {
                element.classList.add('is-invalid');
                valid = false;
            }
        });

        const noHp = document.getElementById('no_hp');
        if (!/^\d{10,15}$/.test(noHp.value)) {
            noHp.classList.add('is-invalid');
            valid = false;
        }

        const gender = form.querySelector('input[name="jenis_kelamin"]:checked');
        if (!gender) {
            genderFeedback.textContent = 'Pilih jenis kelamin.';
            valid = false;
        } else {
            genderFeedback.textContent = '';
        }

        if (!jurusanInput.value) {
            jurusanInput.classList.add('is-invalid');
            valid = false;
        }

        return valid;
    }

    // ONSUBMIT: cegah pengiriman langsung dan tampilkan modal bila valid.
    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!validateForm()) {
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) firstInvalid.focus();
            return;
        }

        const values = {
            'Nama Lengkap': namaInput.value.trim(),
            'NISN': nisnInput.value.trim(),
            'Tempat Lahir': document.getElementById('tempat_lahir').value.trim(),
            'Tanggal Lahir': document.getElementById('tanggal_lahir').value,
            'Jenis Kelamin': form.querySelector('input[name="jenis_kelamin"]:checked').value,
            'Alamat': document.getElementById('alamat').value.trim(),
            'Asal Sekolah': document.getElementById('asal_sekolah').value.trim(),
            'Nomor HP': document.getElementById('no_hp').value.trim(),
            'Pilihan Jurusan': jurusanInput.options[jurusanInput.selectedIndex].text
        };

        confirmGrid.innerHTML = Object.entries(values).map(function ([label, value]) {
            return `<div class="confirm-item"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></div>`;
        }).join('');

        if (konfirmasiModal) konfirmasiModal.show();
    });

    // ONCLICK: kirim formulir ke proses_pendaftaran.php setelah persetujuan.
    setujuKirim.addEventListener('click', function () {
        setujuKirim.disabled = true;
        setujuKirim.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
        form.submit();
    });

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    if (namaInput.value) namaPreview.textContent = namaInput.value;
    updateNisnIndicator();
    updateJurusanInfo();
});
