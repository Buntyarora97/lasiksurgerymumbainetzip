(() => {
  const init = () => {
    const search = document.querySelector('[data-faq-search]');
    const items = [...document.querySelectorAll('[data-faq-item]')];
    const groups = [...document.querySelectorAll('[data-faq-group]')];
    const buttons = [...document.querySelectorAll('[data-faq-filter]')];
    const count = document.querySelector('[data-faq-count]');
    if (!search || !items.length) return;

    let activeGroup = 'all';
    const update = () => {
      const query = search.value.trim().toLocaleLowerCase();
      let visible = 0;
      for (const item of items) {
        const inGroup = activeGroup === 'all' || item.dataset.faqCategory === activeGroup;
        const text = (item.dataset.searchText || item.textContent || '').toLocaleLowerCase();
        const matches = inGroup && (!query || text.includes(query));
        item.hidden = !matches;
        if (matches) visible += 1;
      }
      for (const group of groups) {
        group.hidden = !group.querySelector('[data-faq-item]:not([hidden])');
      }
      if (count) count.textContent = `${visible} ${visible === 1 ? 'question' : 'questions'} shown`;
    };

    search.addEventListener('input', update);
    for (const button of buttons) {
      button.addEventListener('click', () => {
        activeGroup = button.dataset.faqFilter || 'all';
        for (const filter of buttons) {
          filter.setAttribute('aria-pressed', String(filter === button));
        }
        update();
      });
    }
    update();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
