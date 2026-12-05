const player = document.querySelector('#player');
const movie = player.querySelector('video');

if (typeof player.showModal === 'function') {
  for (const trigger of document.querySelectorAll('[data-preview]')) {
    trigger.addEventListener('click', (event) => {
      if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      const card = document.getElementById(trigger.dataset.preview);
      const repeat = card?.querySelector('.repeat');
      if (!repeat) return;
      event.preventDefault();
      player.querySelector('#player-title').textContent = card.querySelector('h3').textContent;
      player.querySelector('.player-repeat').href = repeat.href;
      movie.poster = card.querySelector('img').src;
      movie.src = trigger.href;
      player.showModal();
      movie.play().catch(() => { /* Native controls also allow manual playback. */ });
    });
  }
  player.querySelector('.close').addEventListener('click', () => player.close());
  player.addEventListener('click', (event) => {
    if (event.target !== player) return;
    const rect = player.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) player.close();
  });
  player.addEventListener('close', () => {
    movie.pause();
    movie.removeAttribute('src');
    movie.load();
  });
}
