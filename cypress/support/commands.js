// =============================================================
// commands.js - perintah kustom bersama (Modul 5 PKPL)
// SUT   : SmartClean (http://localhost/smartclean)
// Author: Muhammad Arifin - NIM 202310370311054
//
// Data terkontrol: akun uji user biasa (ID 30) di database lokal XAMPP.
// =============================================================
const USER = { email: 'modul5@demo.com', password: 'password' };

// Login lewat UI agar setiap test mandiri (Isolation, Tabel 2.1)
Cypress.Commands.add('loginUI', (email = USER.email, password = USER.password) => {
  cy.visit('/login.php');
  cy.get('#email').type(email);
  cy.get('#password').type(password, { log: false });
  cy.contains('button', 'Masuk').click();
});
