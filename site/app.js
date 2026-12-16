const timers = new WeakMap();
let lastMessage = '';

function report(button, ok) {
  const tip = button.nextElementSibling;
  clearTimeout(timers.get(button));
  button.removeAttribute('data-copied');
  button.removeAttribute('data-failed');

  let message = ok ? 'Copied' : 'Copy failed';
  if (message === lastMessage) message += '\u00A0';
  lastMessage = message;

  tip.textContent = '';
  void button.offsetWidth;
  button.setAttribute(ok ? 'data-copied' : 'data-failed', '');
  requestAnimationFrame(() => {
    tip.textContent = message;
  });

  timers.set(
    button,
    setTimeout(() => {
      button.removeAttribute('data-copied');
      button.removeAttribute('data-failed');
      tip.textContent = '';
    }, 2000)
  );
}

async function copy(button, target) {
  const text = target.matches('input, textarea')
    ? target.value
    : target.innerText.trim();
  if (!text) return;

  try {
    await navigator.clipboard.writeText(text);
    report(button, true);
  } catch {
    report(button, false);
  }
}

document.addEventListener(
  'command',
  (event) => {
    if (event.command === '--copy') {
      copy(event.source, event.target);
    }
  },
  true
);

if (!('CommandEvent' in window)) {
  document.addEventListener('click', (event) => {
    if (event.defaultPrevented) return;
    const button = event.target.closest('button[command="--copy"]');
    if (!button) return;
    const target = document.getElementById(button.getAttribute('commandfor'));
    if (target) copy(button, target);
  });
}

// Interactive Hero Preview (Contact vs Newsletter)
const previewTabs = document.querySelectorAll('.preview-tab');
const heroShortcode = document.getElementById('hero-shortcode');
const subjectWrap = document.getElementById('demo-subject-wrap');
const msgWrap = document.getElementById('demo-msg-wrap');
const lgpdWrap = document.getElementById('demo-lgpd-wrap');
const demoStatus = document.getElementById('demo-status');
const demoForm = document.getElementById('demo-form');

previewTabs.forEach((tab) => {
  tab.addEventListener('click', () => {
    const mode = tab.dataset.preview;
    previewTabs.forEach((t) => {
      const active = t === tab;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', String(active));
    });

    if (mode === 'newsletter') {
      heroShortcode.textContent = '[formulario_contato id="2"]';
      subjectWrap.hidden = true;
      msgWrap.hidden = true;
      lgpdWrap.hidden = false;
    } else {
      heroShortcode.textContent = '[formulario_contato id="1"]';
      subjectWrap.hidden = false;
      msgWrap.hidden = false;
      lgpdWrap.hidden = true;
    }
    demoStatus.textContent = '';
  });
});

if (demoForm) {
  demoForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const isNewsletter = !lgpdWrap.hidden;
    demoStatus.textContent = isNewsletter
      ? 'Lead saved & synced to Mailchimp / ActiveCampaign.'
      : 'Message validated, logged, and queued via WP SMTP.';
  });
}
