(() => {
  const STAGE_WIDTH = 1920;
  const STAGE_HEIGHT = 1080;
  const SCENE_HOLD_MS = 900;
  const TRANSITION_MS = 850;
  const IDLE_MS = 2500;
  const COUNT_MS = 900;
  // Tốc độ đọc ước lượng khi một cảnh chưa có file giọng
  const SECONDS_PER_CHAR = 0.07;

  const scenes = window.NARRATION;
  const voices = window.VOICE || {};
  const $ = (id) => document.getElementById(id);
  const stage = $('stage');
  const audio = $('voice');
  const caption = $('caption');

  let sceneIndex = 0;
  let beat = 0;
  let playing = false;
  let live = false;
  let captionsOn = true;
  let timers = [];
  let clockStart = 0;
  let fallback = false;
  let holdTimer = null;

  // Mười yêu cầu của cảnh tranh chấp
  const WINNER = 4;
  for (let n = 0; n < 10; n++) {
    const chip = document.createElement('i');
    const left = n < 5 ? 0 : 84;
    const top = (n % 5) * 78;
    chip.textContent = n + 1;
    chip.className = n === WINNER ? 'win' : '';
    chip.style.cssText = `left:${left}px;top:${top}px;--n:${n};--in:${Math.round((230 - top) * 0.3)}px;--win:${228 - top}px`;
    $('runners').append(chip);
  }

  function later(callback, delay) { timers.push(setTimeout(callback, delay)); }
  function clearTimers() { timers.forEach(clearTimeout); timers = []; clearTimeout(holdTimer); holdTimer = null; }

  function countUp(element, delay) {
    const target = Number(element.dataset.count);
    element.textContent = '0';
    later(() => {
      const begin = performance.now();
      (function step(now) {
        const progress = Math.min(1, Math.max(0, (now - begin) / COUNT_MS));
        element.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3)));
        if (progress < 1) { requestAnimationFrame(step); }
      })(begin);
    }, delay);
  }

  // Trạng thái hình chỉ phụ thuộc (cảnh, câu), nhờ vậy lùi hay nhảy cóc đều dựng lại đúng
  function render(nextScene, nextBeat, smooth) {
    const changedScene = nextScene !== sceneIndex || !document.querySelector('.scene.active');
    const previous = $(scenes[sceneIndex].id);
    clearTimers();
    sceneIndex = nextScene;
    beat = nextBeat;
    const section = $(scenes[sceneIndex].id);
    stage.classList.toggle('jump', !smooth);

    if (changedScene) {
      document.querySelectorAll('.scene').forEach((item) => item.classList.remove('active', 'enter', 'leaving'));
      if (smooth && previous !== section) {
        previous.classList.add('leaving');
        section.classList.add('enter');
        setTimeout(() => previous.classList.remove('leaving'), TRANSITION_MS);
      }
      section.classList.add('active');
    }
    for (let i = 1; i <= 5; i++) { section.classList.toggle(`b${i}`, i <= beat); }
    section.querySelectorAll('[data-b]').forEach((element) => {
      const shown = Number(element.dataset.b) <= beat;
      const gone = element.dataset.out && Number(element.dataset.out) <= beat;
      let delay = 0;
      if (smooth && gone && Number(element.dataset.out) === beat) { delay = Number(element.dataset.od || 0); }
      else if (smooth && shown && Number(element.dataset.b) === beat) { delay = Number(element.dataset.d || 0); }
      element.style.transitionDelay = `${delay}ms`;
      element.classList.toggle('on', shown && !gone);
    });
    section.querySelectorAll('[data-hot]').forEach((node) => node.classList.toggle('hot', Number(node.dataset.hot) <= beat));
    section.querySelectorAll('[data-count]').forEach((element) => {
      if (smooth && Number(element.closest('[data-b]').dataset.b) === beat) { countUp(element, Number(element.dataset.cd || 0)); }
      else { element.textContent = element.dataset.count; }
    });

    const line = scenes[sceneIndex].beats[beat - 1];
    caption.hidden = !captionsOn || !line;
    caption.querySelector('span').textContent = line ? line.text : '';
    if (smooth && line) { (line.sfx || []).forEach(([name, delay]) => later(() => window.SFX.play(name), delay)); }
    document.querySelectorAll('#ticks button').forEach((tick, i) => { tick.classList.toggle('past', i < sceneIndex); tick.classList.toggle('now', i === sceneIndex); });
    stage.dataset.at = `${scenes[sceneIndex].id}.${beat}`;
    // Một số trình duyệt chặn lệnh này khi mở file trực tiếp từ máy, mất tính năng nhớ vị trí nhưng bài vẫn chạy
    try { history.replaceState(null, '', `#${stage.dataset.at}`); } catch { /* không nhớ vị trí */ }
  }

  function startsOf(index) {
    const voice = voices[scenes[index].id];
    if (voice && !fallback) { return { starts: voice.starts, end: voice.end }; }
    let time = 0;
    const starts = scenes[index].beats.map((item) => { const start = time; time += 1 + item.text.length * SECONDS_PER_CHAR; return start; });
    return { starts, end: time };
  }

  function now() { return fallback || !voices[scenes[sceneIndex].id] ? (performance.now() - clockStart) / 1000 : audio.currentTime; }

  function playFrom(index, beatNumber) {
    const voice = voices[scenes[index].id];
    fallback = !voice;
    const start = startsOf(index).starts[beatNumber - 1];
    clockStart = performance.now() - start * 1000;
    if (voice) {
      if (!audio.src.endsWith(voice.src)) { audio.src = voice.src; }
      audio.currentTime = start;
      audio.play().catch((error) => { if (error.name !== 'AbortError') { useFallback(); } });
    } else { audio.pause(); }
  }

  function useFallback() {
    if (!playing || fallback) { return; }
    fallback = true;
    clockStart = performance.now() - startsOf(sceneIndex).starts[beat - 1] * 1000;
  }
  audio.addEventListener('error', useFallback);

  function setPlaying(value) {
    playing = value;
    $('b-play').textContent = playing ? 'Dừng' : 'Phát';
    if (!playing) { audio.pause(); clearTimers(); }
  }

  function loop() {
    if (playing && !holdTimer) {
      const { starts, end } = startsOf(sceneIndex);
      const time = now();
      const next = beat < starts.length && time >= starts[beat];
      if (next) { render(sceneIndex, beat + 1, true); }
      else if (time >= end - 0.02 || (!fallback && audio.ended)) {
        if (sceneIndex === scenes.length - 1) { setPlaying(false); }
        else {
          holdTimer = setTimeout(() => {
            holdTimer = null;
            render(sceneIndex + 1, 1, true);
            playFrom(sceneIndex, 1);
          }, SCENE_HOLD_MS);
        }
      }
    }
    requestAnimationFrame(loop);
  }

  function go(index, beatNumber, smooth) {
    render(index, beatNumber, smooth);
    if (playing) { playFrom(index, beatNumber); }
  }
  function next() {
    if (beat < scenes[sceneIndex].beats.length) { go(sceneIndex, beat + 1, true); }
    else if (sceneIndex < scenes.length - 1) { go(sceneIndex + 1, 1, true); }
  }
  function back() {
    if (beat > 1) { go(sceneIndex, beat - 1, false); }
    else if (sceneIndex > 0) { go(sceneIndex - 1, scenes[sceneIndex - 1].beats.length, false); }
  }
  function togglePlay() {
    if (live) { next(); return; }
    if (playing) { setPlaying(false); return; }
    setPlaying(true);
    playFrom(sceneIndex, beat);
  }
  function toggleCaptions() { captionsOn = !captionsOn; caption.hidden = !captionsOn; $('b-cc').setAttribute('aria-pressed', captionsOn); }
  function toggleSfx() { $('b-sfx').setAttribute('aria-pressed', window.SFX.toggle()); }
  function toggleFull() { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen(); }

  function begin(isLive) {
    live = isLive;
    window.SFX.unlock();
    $('start').hidden = true;
    document.body.classList.add('started');
    $('b-play').hidden = live;
    // Tự thuyết trình thì ẩn phụ đề để người nghe nhìn vào người nói, bấm C để hiện lại
    if (live) { toggleCaptions(); }
    render(sceneIndex, beat || 1, true);
    if (!live) { setPlaying(true); playFrom(sceneIndex, beat); }
  }

  function fit() {
    const scale = Math.min(innerWidth / STAGE_WIDTH, innerHeight / STAGE_HEIGHT);
    stage.style.transform = `scale(${scale}) translate(-50%, -50%)`;
    document.documentElement.style.setProperty('--s', scale);
    document.documentElement.style.setProperty('--lb', `${Math.max(0, (innerHeight - STAGE_HEIGHT * scale) / 2)}px`);
  }

  let idleTimer = null;
  function wake() { document.body.classList.add('show'); clearTimeout(idleTimer); idleTimer = setTimeout(() => document.body.classList.remove('show'), IDLE_MS); }

  scenes.forEach((scene, index) => {
    const tick = document.createElement('button');
    tick.title = scene.name;
    tick.setAttribute('aria-label', `Cảnh ${index + 1}: ${scene.name}`);
    tick.addEventListener('click', () => go(index, 1, true));
    $('ticks').append(tick);
  });
  $('play-voice').addEventListener('click', () => begin(false));
  $('play-live').addEventListener('click', () => begin(true));
  $('b-prev').addEventListener('click', back);
  $('b-next').addEventListener('click', next);
  $('b-play').addEventListener('click', togglePlay);
  $('b-cc').addEventListener('click', toggleCaptions);
  $('b-sfx').addEventListener('click', toggleSfx);
  $('b-full').addEventListener('click', toggleFull);
  addEventListener('resize', fit);
  addEventListener('mousemove', wake);
  addEventListener('touchstart', wake, { passive: true });
  stage.addEventListener('click', () => { if (live) { next(); } });
  addEventListener('keydown', (event) => {
    if (!document.body.classList.contains('started') || event.metaKey || event.ctrlKey || event.altKey) { return; }
    const onButton = event.target.tagName === 'BUTTON';
    const actions = {
      ArrowRight: () => (event.shiftKey ? go(Math.min(sceneIndex + 1, scenes.length - 1), 1, true) : next()),
      ArrowLeft: () => (event.shiftKey ? go(Math.max(sceneIndex - 1, 0), 1, false) : back()),
      PageDown: next, PageUp: back, c: toggleCaptions, s: toggleSfx, f: toggleFull
    };
    if (!onButton) { actions[' '] = togglePlay; }
    const action = actions[event.key] || actions[event.key.toLowerCase()];
    if (action) { event.preventDefault(); action(); }
  });

  const [hashScene, hashBeat] = location.hash.slice(1).split('.');
  const found = scenes.findIndex((scene) => scene.id === hashScene);
  if (found >= 0) { sceneIndex = found; beat = Math.min(Math.max(Number(hashBeat) || 1, 1), scenes[found].beats.length); }
  const makers = new Set(scenes.map((scene) => voices[scene.id]?.by || 'none'));
  $('start-note').textContent = makers.has('macos') ? 'Đang dùng giọng tạm của máy. Chạy make-voice.mjs với khóa ElevenLabs để có giọng chính thức.' : makers.has('none') ? 'Có cảnh chưa có giọng đọc, cảnh đó sẽ chạy theo phụ đề.' : '';
  fit();
  requestAnimationFrame(loop);
})();
