
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. PROFILE DROPDOWN
    // =====================================

    const profileMenu = document.getElementById("profileMenu");
    const profileButton = document.getElementById("profileButton");
    const profileDropdown = document.getElementById("profileDropdown");

    if (profileMenu && profileButton && profileDropdown) {

        // Membuka dan menutup dropdown
        profileButton.addEventListener("click", function (event) {
            event.stopPropagation();

            profileDropdown.classList.toggle("show");
            profileMenu.classList.toggle("open");
        });

        // Menutup dropdown ketika klik di luar
        document.addEventListener("click", function (event) {

            if (!profileMenu.contains(event.target)) {
                profileDropdown.classList.remove("show");
                profileMenu.classList.remove("open");
            }

        });

        // Menutup dropdown menggunakan tombol Escape
        document.addEventListener("keydown", function (event) {

            if (event.key === "Escape") {
                profileDropdown.classList.remove("show");
                profileMenu.classList.remove("open");
            }

        });

    }


    // =====================================
    // 2. CHANGE PROFILE PHOTO
    // =====================================

    const changePhotoButton = document.getElementById("changePhotoButton");
    const photoInput = document.getElementById("photoInput");
    const profileAvatar = document.getElementById("profileAvatar");
    const navbarAvatar = document.querySelector(".navbar-avatar");

    if (changePhotoButton && photoInput) {

        // Membuka pilihan foto
        changePhotoButton.addEventListener("click", function () {
            photoInput.click();
        });

        // Mengambil foto yang dipilih
        photoInput.addEventListener("change", function () {

            const file = photoInput.files[0];

            if (!file) {
                return;
            }

            // Memastikan file berupa gambar
            if (!file.type.startsWith("image/")) {
                alert("Silakan pilih file gambar!");
                photoInput.value = "";
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {

                // Mengubah foto pada kartu profil
                if (profileAvatar) {

                    profileAvatar.innerHTML = "";

                    const image = document.createElement("img");

                    image.src = event.target.result;
                    image.alt = "Foto Profil";

                    profileAvatar.appendChild(image);
                }

                // Mengubah foto pada navbar
                if (navbarAvatar) {
                    navbarAvatar.src = event.target.result;
                }

            };

            reader.readAsDataURL(file);

        });

    }


    // =====================================
    // 3. LOGOUT
    // =====================================

    const logoutButton = document.getElementById("logoutButton");
    const logoutTop = document.getElementById("logoutTop");

    function handleLogout(event) {

        event.preventDefault();

        const confirmation = confirm(
            "Apakah kamu yakin ingin keluar dari akun?"
        );

        if (confirmation) {

            alert(
                "Fitur logout belum terhubung dengan sistem login."
            );

        }

    }

    if (logoutButton) {
        logoutButton.addEventListener("click", handleLogout);
    }

    if (logoutTop) {
        logoutTop.addEventListener("click", handleLogout);
    }

});
