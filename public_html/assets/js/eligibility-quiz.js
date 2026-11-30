(() => {
  const init = () => {
    const root = document.querySelector('[data-eligibility-quiz]');
    if (!root) return;
    const form = root.querySelector('form');
    const error = root.querySelector('[data-quiz-error]');
    const button = root.querySelector('[data-quiz-submit]');
    const resultPanel = root.querySelector('[data-quiz-result]');
    const resultTitle = root.querySelector('[data-quiz-result-title]');
    const resultMessage = root.querySelector('[data-quiz-result-message]');
    const whatsappLink = root.querySelector('[data-quiz-whatsapp]');
    if (!form || !button || !resultPanel) return;

    const resultFor = () => {
      const answer = (id) => form.elements[id]?.value || '';
      const age = answer('q1');
      const power = answer('q2');
      const astigmatism = answer('q3');
      const stability = answer('q4');
      const pregnancy = answer('q6');
      const systemic = answer('q7');
      const dryEye = answer('q8');

      if (age === 'Under 18' || pregnancy === 'Yes') {
        const reasons = [];
        if (age === 'Under 18') reasons.push('You are under 18');
        if (pregnancy === 'Yes') reasons.push('You are currently pregnant or breastfeeding');
        return {
          title: 'Not the right time to assess surgery',
          message: `LASIK isn’t performed in this situation right now. ${reasons.join('; ')}. Happy to advise on next steps when the time is right.`,
        };
      }
      if (stability === 'No, still changing' || stability === 'Not sure' ||
          dryEye === 'Frequently' || systemic === 'Yes, uncontrolled' ||
          power === 'Not sure' || astigmatism === 'Not sure') {
        return {
          title: 'Needs tests before we can say',
          message: 'A few of your answers need a closer look before we can confirm candidacy — this is common and usually resolvable. Book an evaluation to get a clear answer.',
        };
      }
      if (power === 'Above -12' || astigmatism === 'Moderate-high' || age === '45+') {
        return {
          title: 'Possibly a candidate — needs evaluation',
          message: 'Your answers suggest ICL or RLE may be worth discussing alongside standard LASIK — a full evaluation will confirm which fits best.',
        };
      }
      if ((age === '18-40' || age === '40-45') &&
          ['0 to -3', '-3 to -8', '-8 to -12'].includes(power) &&
          stability === 'Yes' && pregnancy !== 'Yes' &&
          systemic !== 'Yes, uncontrolled' && dryEye !== 'Frequently') {
        return {
          title: 'Likely a good candidate',
          message: 'Based on your answers, you may be a good candidate for LASIK, Contoura Vision or SMILE. Book a full evaluation to confirm.',
        };
      }
      return {
        title: 'Needs tests before we can say',
        message: 'A full eye evaluation is needed before candidacy can be discussed. The quiz cannot determine which procedure is suitable.',
      };
    };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      error.hidden = true;
      if (!form.reportValidity()) return;
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      button.textContent = 'Saving your request…';

      try {
        const payload = new URLSearchParams();
        for (const [key, value] of new FormData(form).entries()) {
          if (!/^q[1-8]$/.test(key)) payload.append(key, value);
        }
        payload.set('message', 'Eligibility check completed; quiz answers were not sent or stored.');
        const response = await fetch(form.action, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          },
          body: payload.toString(),
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.message || 'We could not save your request. Please call the clinic.');

        const result = resultFor();
        resultTitle.textContent = result.title;
        resultMessage.textContent = result.message;
        const whatsapp = new URL(root.dataset.whatsappUrl);
        whatsapp.searchParams.set('text', `I completed the general LASIK eligibility check. ${result.message}`);
        whatsappLink.href = whatsapp.toString();
        resultPanel.hidden = false;
        resultPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch (submitError) {
        error.textContent = submitError.message || 'We could not save your request. Please call the clinic.';
        error.hidden = false;
      } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = 'Show my general result <span aria-hidden="true">→</span>';
      }
    });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
