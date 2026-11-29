function handleLogin(event) {
  event.preventDefault(); // Mencegah form reload halaman


  let email = event.target.querySelector('input[type="email"]').value;

  if (email) {
    alert("Login berhasil! Selamat datang " + email);
    window.location.href = "index.html"; // Pindah ke beranda
  }
}

function cariBuku() {
  let input = document.getElementById("inputCari").value.toLowerCase();
  let cards = document.getElementsByClassName("card-buku");

  for (let i = 0; i < cards.length; i++) {
    let judul = cards[i].querySelector("h3").innerText.toLowerCase();
    let penulis = cards[i].querySelector("p").innerText.toLowerCase();

    if (judul.includes(input) || penulis.includes(input)) {
      cards[i].style.display = "block";
    } else {
      cards[i].style.display = "none";
    }
  }
}

function handleRegister(event) {
    event.preventDefault(); // Mencegah form reload halaman

    let password = document.getElementById("password").value;
    let confirmPassword = document.getElementById("confirmPassword").value;

    // Validasi sederhana: cek apakah kata sandi sama
    if (password !== confirmPassword) {
        alert("Kata sandi dan konfirmasi kata sandi tidak sama!");
        return; // Stop proses kalau tidak sama
    }

    // jika berhasil
    alert("Pendaftaran berhasil! Silakan masuk dengan akun Anda.");
    window.location.href = "login.html"; // Balik ke halaman login
}