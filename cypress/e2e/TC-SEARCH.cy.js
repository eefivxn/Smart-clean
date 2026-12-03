/// <reference types="cypress" />
// =============================================================
// TC-SEARCH - Fitur Cari Layanan (hanya membaca data, tidak perlu reset)
// Data: katalog layanan bawaan database (Deep Clean, Regular Cleaning, dst.)
// =============================================================
describe('TC-SEARCH - Cari Layanan SmartClean', () => {
  beforeEach(() => {
    cy.viewport(1440, 900);
    cy.loginUI();
    cy.url().should('include', '/user/dashboard.php');
  });

  it('TC-SEARCH-01 - Pengguna mencari "Deep" dan melihat kartu layanan Deep Clean', () => {
    cy.visit('/user/services.php');
    cy.get('#search-service').type('Deep');
    cy.contains('button', 'Cari').click();
    cy.url().should('include', 'q=Deep');
    cy.get('.service-card').should('have.length.at.least', 1);
    cy.get('.service-card h3').first().should('contain.text', 'Deep Clean');
    cy.screenshot('TC-SEARCH-01');
  });

  it('TC-SEARCH-02 - Kata kunci 101 karakter ditolak dengan pesan "Kata kunci maksimal 100 karakter."', () => {
    // Lewat URL karena kolom input dibatasi maxlength=100 di browser
    cy.visit('/user/services.php?q=' + 'a'.repeat(101));
    cy.get('.alert-danger').should('be.visible')
      .and('contain.text', 'Kata kunci maksimal 100 karakter.');
    cy.screenshot('TC-SEARCH-02');
  });

  it('TC-SEARCH-03 - Kata kunci tidak dikenal menampilkan "Layanan tidak ditemukan"', () => {
    cy.visit('/user/services.php');
    cy.get('#search-service').type('zzzxyz');
    cy.contains('button', 'Cari').click();
    cy.contains('h3', 'Layanan tidak ditemukan').should('be.visible');
    cy.get('.service-card').should('not.exist');
    cy.screenshot('TC-SEARCH-03');
  });
});
