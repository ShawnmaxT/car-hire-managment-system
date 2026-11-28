(function () {
  'use strict';

  function toDate(s) { return new Date(s + 'T00:00:00'); }
  function diff(a, b) { return Math.round((toDate(b) - toDate(a)) / 864e5); }
  function kes(n) { return 'KES ' + Math.round(n).toLocaleString('en-KE'); }

  /* Ask before destructive actions. */
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  /* Live price on the new booking form. */
  var bf = document.getElementById('booking-form');
  if (bf) {
    var bq = document.getElementById('quote');
    var updateBooking = function () {
      var opt = bf.car_id.options[bf.car_id.selectedIndex];
      var days = diff(bf.start_date.value, bf.end_date.value);
      if (!opt || !opt.dataset.rate || !bf.start_date.value || !bf.end_date.value || isNaN(days) || days < 1) {
        bq.className = 'quote warn';
        bq.textContent = 'The return date must be after the pickup date.';
        return;
      }
      var rate = parseFloat(opt.dataset.rate), total = days * rate, dep = parseFloat(bf.deposit.value) || 0;
      bq.className = 'quote';
      bq.textContent = days + ' day' + (days === 1 ? '' : 's') + ' x ' + kes(rate) + ' = ' + kes(total) +
        '. Balance due on return: ' + kes(Math.max(0, total - dep)) + '.';
    };
    bf.addEventListener('input', updateBooking);
    bf.addEventListener('change', updateBooking);
    updateBooking();
  }

  /* Live total on the return form. */
  var rf = document.getElementById('return-form');
  if (rf) {
    var rq = document.getElementById('quote');
    var start = rf.dataset.start, end = rf.dataset.end, rate = parseFloat(rf.dataset.rate), deposit = parseFloat(rf.dataset.deposit);
    var updateReturn = function () {
      var d = rf.returned_on.value;
      if (!d) { return; }
      var used = Math.max(1, diff(start, d)), late = Math.max(0, diff(end, d));
      var total = Math.max(diff(start, end), used) * rate;
      rq.className = 'quote' + (late ? ' warn' : '');
      rq.textContent = (late ? late + ' late day' + (late === 1 ? '' : 's') + ' charged at the daily rate. ' : 'Returned on time. ') +
        'Final total ' + kes(total) + ', less deposit ' + kes(deposit) + ' = collect ' + kes(Math.max(0, total - deposit)) + '.';
    };
    rf.addEventListener('input', updateReturn);
    updateReturn();
  }
})();
