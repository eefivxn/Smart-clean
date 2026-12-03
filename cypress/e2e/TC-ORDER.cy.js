/// <reference types="cypress" />
// =============================================================
// TC-ORDER - Fitur Buat Pesanan + verifikasi Riwayat Pesanan
// Data   : user modul5@demo.com; layanan Regular Cleaning (Rp 25.000),
//          2 pasang => total Rp 50.000, metode COD (tanpa modal QRIS).
// Reset  : catatan pesanan memakai awalan "cypress-" + timestamp, sehingga bisa
//          dibersihkan dengan SQL:
//          DELETE FROM orders WHERE user_id=30 AND notes LIKE 'cypress-%';
// Isolasi: tiap test login sendiri dan membuat pesanannya sendiri.
// =============================================================

// Mengisi dan mengirim form pesanan (dipakai ulang oleh beberapa test)
const isiFormPesanan = ({ qty, notes }) => {
  cy.visit('/user/order.php');
  cy.get('#serviceSelect option').contains('Regular Cleaning').then(($opt) => {
    cy.get('#serviceSelect').select($opt.val());
  });
  cy.get('#quantityInput').clear().type(String(qty));
  cy.get('#orderNotes').type(notes);
  cy.get('#pm-cod').check({ force: true });   // radio disembunyikan CSS kartu pembayaran
};

describe('TC-ORDER - Buat Pesanan SmartClean', () => {
  beforeEach(() => {
    cy.viewport(1440, 900);
    cy.loginUI();
    cy.url().should('include', '/user/dashboard.php');
  });

  it('TC-ORDER-01 - Pengguna membuat pesanan Regular Cleaning 2 pasang COD dan melihat pesan sukses', () => {
    isiFormPesanan({ qty: 2, notes: `cypress-${Date.now()}` });
    cy.contains('button', 'Buat Pesanan Sekarang').click();
    cy.url().should('include', '/user/history.php');
    cy.get('.alert-success').should('be.visible')
      .and('contain.text', 'Pesanan berhasil dibuat!');
    cy.screenshot('TC-ORDER-01');
  });

  it('TC-ORDER-02 - Pesanan baru muncul di Riwayat Pesanan dengan layanan, jumlah, total, dan status Menunggu', () => {
    const catatan = `cypress-${Date.now()}`;
    isiFormPesanan({ qty: 2, notes: catatan });
    cy.contains('button', 'Buat Pesanan Sekarang').click();
    cy.url().should('include', '/user/history.php');
    cy.contains('tr', catatan).within(() => {
      cy.contains('Regular Cleaning').should('be.visible');
      cy.contains('2 pasang').should('be.visible');
      cy.contains('Rp 50.000').should('be.visible');
      cy.contains('Menunggu').should('be.visible');
    });
    cy.screenshot('TC-ORDER-02');
  });

  it('TC-ORDER-03 - Jumlah sepatu 21 ditolak dengan pesan "Jumlah sepatu harus antara 1 sampai 20 pasang."', () => {
    isiFormPesanan({ qty: 5, notes: `cypress-${Date.now()}` });
    // Lepas batas HTML5 agar validasi sisi server yang diuji
    cy.get('#quantityInput').invoke('removeAttr', 'max').clear().type('21');
    cy.contains('button', 'Buat Pesanan Sekarang').click();
    cy.url().should('include', '/user/order.php');
    cy.get('.alert-danger').should('be.visible')
      .and('contain.text', 'Jumlah sepatu harus antara 1 sampai 20 pasang.');
    cy.screenshot('TC-ORDER-03');
  });
});
