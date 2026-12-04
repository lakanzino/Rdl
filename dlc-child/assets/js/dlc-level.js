/**
 * آزمون تعیین سطح DLC.
 *
 * همه‌چیز در مرورگر محاسبه می‌شود؛ هیچ درخواستی به سرور فرستاده نمی‌شود.
 */
(function () {
  'use strict';

  var root = document.getElementById('dlc-quiz');
  if (!root || typeof DLC_LEVEL === 'undefined') {
    return;
  }

  var data = DLC_LEVEL;
  var questions = data.questions || [];
  var bands = data.bands || [];
  var perQuestion = data.perQuestion || 5;
  var calcMs = data.calcMs || 10000;

  var state = { index: 0, answers: [], current: null, locked: false, score: 0 };

  var steps = root.querySelectorAll('[data-step]');
  var fill = root.querySelector('[data-quiz-fill]');
  var currentLabel = root.querySelector('[data-quiz-current]');
  var totalLabel = root.querySelector('[data-quiz-total]');

  var fa = function (n) {
    return String(n).replace(/\d/g, function (d) {
      return '۰۱۲۳۴۵۶۷۸۹'[+d];
    });
  };

  function showStep(name) {
    steps.forEach(function (step) {
      var on = step.getAttribute('data-step') === String(name);
      step.hidden = !on;
      step.classList.toggle('is-active', on);
    });
  }

  function setProgress() {
    var done = state.answers.filter(function (a) { return a !== null; }).length;
    var pct = questions.length ? Math.round((done / questions.length) * 100) : 0;
    if (fill) {
      fill.style.width = pct + '%';
    }
    if (currentLabel) {
      currentLabel.textContent = fa(Math.min(done + 1, questions.length));
    }
  }

  function renderQuestion(i) {
    state.locked = false;
    state.current = null;
    showStep(i);
    if (totalLabel) {
      totalLabel.textContent = fa(questions.length);
    }
    setProgress();
    var step = root.querySelector('[data-step="' + i + '"]');
    if (!step) {
      return;
    }
    step.querySelectorAll('.dlc-quiz__option').forEach(function (btn) {
      btn.classList.remove('is-correct', 'is-wrong', 'is-dim');
      btn.disabled = false;
    });
    var hint = step.querySelector('[data-hint]');
    if (hint) {
      hint.hidden = true;
      hint.classList.remove('is-visible');
    }
    var next = step.querySelector('[data-quiz-next]');
    if (next) {
      next.hidden = true;
      next.textContent = i === questions.length - 1 ? 'دیدن نتیجه' : 'پرسش بعدی';
    }
    var note = step.querySelector('[data-quiz-note]');
    if (note) {
      note.hidden = true;
    }
  }

  function answer(i, choice) {
    if (state.locked) {
      return;
    }
    state.locked = true;
    var item = questions[i];
    var step = root.querySelector('[data-step="' + i + '"]');
    var correct = parseInt(item.answer, 10);
    var isRight = choice === correct;

    state.answers[i] = isRight ? 1 : 0;
    if (isRight) {
      state.score += 1;
    }

    step.querySelectorAll('.dlc-quiz__option').forEach(function (btn) {
      var idx = parseInt(btn.getAttribute('data-option'), 10);
      btn.disabled = true;
      if (idx === correct) {
        btn.classList.add('is-correct');
      } else if (idx === choice) {
        btn.classList.add('is-wrong');
      } else {
        btn.classList.add('is-dim');
      }
    });

    var hint = step.querySelector('[data-hint]');
    if (hint) {
      hint.hidden = false;
      hint.classList.add('is-visible');
      hint.classList.toggle('is-right', isRight);
    }

    var note = step.querySelector('[data-quiz-note]');
    if (note) {
      note.hidden = false;
      note.textContent = isRight ? 'درست بود! ادامه بده.' : 'این یکی را با هم مرور کردیم؛ اشکالی ندارد.';
      note.className = 'dlc-quiz__score-note ' + (isRight ? 'is-right' : 'is-wrong');
    }

    var next = step.querySelector('[data-quiz-next]');
    if (next) {
      next.hidden = false;
      next.focus();
    }
    setProgress();
  }

  function band(score) {
    var points = score * perQuestion;
    var chosen = bands[0];
    bands.forEach(function (b) {
      if (points >= b.min) {
        chosen = b;
      }
    });
    return chosen;
  }

  function finish() {
    showStep('calc');
    var sub = root.querySelector('[data-quiz-calc-sub]');
    var calcFill = root.querySelector('[data-quiz-calc-fill]');
    var messages = [
      'پاسخ‌ها بررسی می‌شوند',
      'نکته‌های گرامری مرور می‌شوند',
      'سطح شما با چارچوب CEFR مقایسه می‌شود',
      'برنامه‌ی پیشنهادی آماده می‌شود',
    ];
    var started = Date.now();

    var tick = setInterval(function () {
      var ratio = Math.min(1, (Date.now() - started) / calcMs);
      if (calcFill) {
        calcFill.style.width = Math.round(ratio * 100) + '%';
      }
      if (sub) {
        sub.textContent = messages[Math.min(messages.length - 1, Math.floor(ratio * messages.length))];
      }
      if (ratio >= 1) {
        clearInterval(tick);
        renderResult();
      }
    }, 120);
  }

  function renderResult() {
    var result = band(state.score);
    var total = questions.length * perQuestion;

    root.querySelector('[data-result-code]').textContent = result.code + ' — ' + result.name;
    root.querySelector('[data-result-title]').textContent = result.title;
    root.querySelector('[data-result-text]').textContent = result.text + ' ' + result.short;
    root.querySelector('[data-result-score]').textContent = fa(state.score * perQuestion);
    root.querySelector('[data-result-total]').textContent = fa(total) + ' نمره';

    var plan = root.querySelector('[data-result-plan]');
    plan.innerHTML = '';
    (result.plan || []).forEach(function (line) {
      var li = document.createElement('li');
      li.textContent = line;
      plan.appendChild(li);
    });

    root.setAttribute('data-band', result.code);
    showStep('result');
    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  root.addEventListener('click', function (event) {
    var target = event.target.closest('button, a');
    if (!target) {
      return;
    }

    if (target.hasAttribute('data-quiz-start')) {
      state.index = 0;
      state.score = 0;
      state.answers = [];
      renderQuestion(0);
      return;
    }

    if (target.classList.contains('dlc-quiz__option')) {
      var step = target.closest('[data-step]');
      answer(parseInt(step.getAttribute('data-step'), 10), parseInt(target.getAttribute('data-option'), 10));
      return;
    }

    if (target.hasAttribute('data-quiz-next')) {
      if (state.index >= questions.length - 1) {
        finish();
      } else {
        state.index += 1;
        renderQuestion(state.index);
      }
      return;
    }

    if (target.hasAttribute('data-quiz-restart')) {
      state.index = 0;
      state.score = 0;
      state.answers = [];
      showStep('intro');
      if (fill) {
        fill.style.width = '0%';
      }
      return;
    }
  });
})();
