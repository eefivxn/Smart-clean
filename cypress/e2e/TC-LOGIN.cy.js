/// <reference types="cypress" />
// =============================================================
// TC-LOGIN - Fitur Login SmartClean
// Jalur positif (01) dan negatif (02).
// Data   : akun modul5@demo.com / password (user ID 30, role user)
// Isolasi: Cypress membersihkan cookie/sesi di tiap test, tidak ada state yang dibawa.
// =============================================================
describe('TC-LOGIN - Login SmartClean', () => {
  beforeEach(() => {
    cy.viewport(1440, 900);
  });

  it('TC-LOGIN-01 - Pengguna terdaftar login dengan data valid dan tiba di Dashboard pengguna', () => {
    cy.loginUI();
    cy.url().should('include', '/user/dashboard.php');          // redirect sesuai role user
    cy.get('h1').should('contain.text', 'Halo,');                // sapaan dashboard tampil
    cy.screenshot('TC-LOGIN-01');
  });

  it('TC-LOGIN-02 - Pengguna login dengan password salah dan melihat pesan "Email atau password salah."', () => {
    cy.visit('/login.php');
    cy.get('#email').type('modul5@demo.com');
    cy.get('#password').type('password-salah');
    cy.contains('button', 'Masuk').click();
    cy.url().should('include', '/login.php');                    // tetap di halaman login
    cy.get('.alert-danger').should('be.visible')
      .and('contain.text', 'Email atau password salah.');
    cy.screenshot('TC-LOGIN-02');
  });
});
