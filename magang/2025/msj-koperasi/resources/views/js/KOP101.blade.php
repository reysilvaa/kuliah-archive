<x-js />

@push('js')
    <script>
        $(document).ready(function() {
            const tanggalBergabungInput = $('input[name="tanggal_bergabung"]');
            if (tanggalBergabungInput.length && !tanggalBergabungInput.val()) {
                tanggalBergabungInput.val(new Date().toISOString().split('T')[0]);
            }

            Input.numbersOnly(['no_telp', 'no_rekening']);
            File.setup('foto_ktp', 'foto_ktppreview', ['image/jpeg', 'image/jpg', 'image/png'], 2 * 1024 * 1024);

            const currentNik = $('input[name="nik"]').val();
            const passwordField = $('#password');
            const passwordVisible = $('#password_visible');
            const emailField = $('input[name="email"]');

            if (currentNik) {
                $('#username_display').val(currentNik);
                const currentPassword = passwordField.val();
                if (currentPassword) {
                    passwordVisible.val(currentPassword);
                    passwordVisible.data('original_value', currentPassword);
                    if (currentPassword !== currentNik) {
                        passwordVisible.data('manually_changed', true);
                    }
                } else if (!passwordVisible.val()) {

                    const isEditMode = $('form').attr('action').includes('/edit/') || $('form').find(
                        'input[name="_method"][value="PUT"]').length > 0;
                    if (!isEditMode) {
                        passwordVisible.val(currentNik);
                        passwordField.val(currentNik);
                        passwordVisible.data('original_value', currentNik);
                    }
                }


                if (emailField.length && emailField.val()) {
                    emailField.data('original_value', emailField.val());
                }
            }

            window.handleNikSelection = function(nik) {
                if (!nik) {
                    return;
                }

                Swal.loading('Loading...', 'Mengambil data karyawan');


                $('#username_display').val(nik);


                if (!passwordVisible.data('manually_changed')) {
                    passwordVisible.val(nik);
                    passwordField.val(nik);
                    passwordVisible.data('original_value', nik);
                }

                $.get("{{ URL::to('anggota/karyawan') }}/" + nik)
                    .done(function(response) {
                        if (response.success) {

                            const readonlyFields = [
                                'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'alamat',
                                'departemen', 'jabatan', 'bagian', 'no_rekening', 'nama_bank',
                                'nama_pemilik_rekening', 'no_ktp'
                            ];

                            readonlyFields.forEach(field => {
                                const input = $(
                                    `input[name="${field}"], textarea[name="${field}"], select[name="${field}"]`
                                );
                                if (input.length && response.data[field]) {
                                    input.val(response.data[field]).attr('title',
                                        'Data otomatis dari karyawan');
                                }
                            });


                            if (response.data.email && emailField.length) {
                                if (!emailField.data('manually_changed')) {
                                    emailField.val(response.data.email);
                                    emailField.data('original_value', response.data.email);
                                    emailField.data('manually_changed', false);
                                    emailField.css('border-left', '');
                                }
                            }

                            Swal.success('Berhasil!', 'Data karyawan berhasil dimuat');
                        }
                    })
                    .fail(function(xhr, status, error) {
                        Swal.error('Error!', 'Gagal mengambil data karyawan: ' + error);
                    });
            };





            if (passwordVisible.length) {

                passwordVisible.on('input', function() {
                    const originalValue = $(this).data('original_value');
                    const currentValue = $(this).val();


                    passwordField.val(currentValue);


                    if (originalValue && currentValue !== originalValue) {
                        $(this).data('manually_changed', true);

                    } else {
                        $(this).data('manually_changed', false);
                    }
                });

                passwordVisible.on('blur', function() {
                    const nik = $('input[name="nik"]').val();
                    const isEditMode = $('form').attr('action').includes('/edit/') || $('form').find(
                        'input[name="_method"][value="PUT"]').length > 0;

                    if (!$(this).val() && nik && !isEditMode) {

                        $(this).val(nik);
                        passwordField.val(nik);
                        $(this).data('original_value', nik);
                        $(this).data('manually_changed', false);
                    } else if (!$(this).val() && isEditMode) {

                        passwordField.val('');
                    }
                });
            }





            if (emailField.length) {

                emailField.on('input', function() {
                    const originalValue = $(this).data('original_value');
                    const currentValue = $(this).val();


                    if (originalValue && currentValue !== originalValue) {
                        $(this).data('manually_changed', true);

                        $(this).css('border-left', '4px solid #3b82f6');
                    } else {
                        $(this).data('manually_changed', false);
                        $(this).css('border-left', '');
                    }
                });


                emailField.on('blur', function() {
                    const currentValue = $(this).val();


                    if (currentValue && !isValidEmail(currentValue)) {
                        Swal.warning('Format Email Tidak Valid',
                            'Silakan masukkan alamat email yang valid (contoh: user@example.com)');
                        $(this).focus();
                    }
                });
            }


            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }





            const toggleAccess = $('#create_user_access');
            const toggleLabel = $('#toggle_label');
            const loginCard = $('#login_info_card');

            if (toggleAccess.length && loginCard.length) {
                toggleAccess.on('change', function() {
                    if (this.checked) {

                        loginCard.show();
                        passwordField.show();
                        $(this).addClass('bg-primary');
                        if (toggleLabel.length) {
                            toggleLabel.html('<strong>Ya, Buat Akses Login</strong>');
                        }
                    } else {

                        loginCard.hide();
                        passwordField.hide();
                        passwordField.val('');
                        passwordVisible.val('');
                        $(this).removeClass('bg-primary');
                        if (toggleLabel.length) {
                            toggleLabel.html('<strong>Tidak, Jangan Buat Akses Login</strong>');
                        }
                    }
                });


                if (toggleAccess.is(':checked')) {
                    toggleAccess.trigger('change');
                }
            }





            const isEditMode = {{ isset($anggota) && $anggota->user_id ? 'true' : 'false' }};

            if (isEditMode) {

                if (passwordVisible.length) {
                    passwordVisible.on('focus', function() {
                        if ($(this).data('pristine') !== false) {
                            $(this).val('').data('pristine', false);
                            passwordField.val('');
                        }
                    });
                }


                if (emailField.length) {
                    @if (isset($anggota) && isset($anggota->email))
                        const anggotaEmail = '{{ $anggota->email ?? '' }}';
                        if (anggotaEmail) {
                            if (!emailField.val()) {
                                emailField.val(anggotaEmail);
                            }
                            emailField.data('original_value', anggotaEmail);
                        }
                    @endif
                }
            }





            const togglePasswordBtn = $('#toggle_password_visible');
            const passwordEyeIcon = $('#password_eye_icon');

            if (togglePasswordBtn.length && passwordVisible.length) {
                togglePasswordBtn.on('click', function() {
                    const type = passwordVisible.attr('type');

                    if (type === 'password') {

                        passwordVisible.attr('type', 'text');
                        passwordEyeIcon.removeClass('fa-eye').addClass('fa-eye-slash');
                    } else {

                        passwordVisible.attr('type', 'password');
                        passwordEyeIcon.removeClass('fa-eye-slash').addClass('fa-eye');
                    }


                    passwordVisible.focus();
                });
            }
        });
    </script>
@endpush
