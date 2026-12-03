// Algemene scripts voor het CMS.
// Staat in een apart bestand (geen inline JavaScript), zodat de strenge Content-Security-Policy
// alle andere scripts kan blokkeren.

// Bevestiging vragen bij formulieren met data-confirm (bijv. verwijderen)
document.addEventListener('submit', function (e) {
  var f = e.target;
  if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) {
    e.preventDefault();
    e.stopImmediatePropagation();
  }
}, true);
