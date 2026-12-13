/*
 * Small progressive enhancements. Every page also works without JavaScript;
 * the server always validates again.
 */
(function () {
  'use strict';

  // Directory filters: when a university is chosen, show only its departments and courses.
  var uni = document.querySelector('[data-scope-parent]');
  if (uni) {
    var scoped = document.querySelectorAll('select[data-scoped]');
    var apply = function () {
      var u = uni.value;
      scoped.forEach(function (select) {
        Array.prototype.forEach.call(select.options, function (opt) {
          if (!opt.dataset.university) return;
          var show = !u || opt.dataset.university === u;
          opt.hidden = !show;
          opt.disabled = !show;
          if (!show && opt.selected) select.value = '';
        });
      });
    };
    uni.addEventListener('change', apply);
    apply();
  }

  // Faculty form: list only the courses of the chosen department's university (FR-30).
  var dept = document.querySelector('[data-testid="field-department"]');
  var list = document.querySelector('[data-course-list]');
  if (dept && list) {
    var hint = document.querySelector('[data-course-hint]');
    var filter = function () {
      var opt = dept.options[dept.selectedIndex];
      var u = opt ? opt.dataset.university : '';
      list.querySelectorAll('.form-check').forEach(function (row) {
        var match = !u || row.dataset.university === u;
        row.classList.toggle('hidden-by-filter', !match);
        if (!match) {
          var box = row.querySelector('input');
          if (box) box.checked = false;
        }
      });
      if (hint) hint.textContent = u ? 'Showing the courses of ' + opt.textContent.split(' · ')[0] + '.' : 'Choose a department to see its university’s courses.';
    };
    dept.addEventListener('change', filter);
    filter();
  }
})();
