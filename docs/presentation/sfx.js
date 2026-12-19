// Hiệu ứng âm thanh tổng hợp bằng Web Audio, không cần file ngoài.
window.SFX = (() => {
  const MASTER_VOLUME = 0.55;
  let context = null;
  let master = null;
  let noiseBuffer = null;
  let enabled = true;

  function unlock() {
    if (!context) {
      context = new (window.AudioContext || window.webkitAudioContext)();
      master = context.createGain();
      master.gain.value = MASTER_VOLUME;
      master.connect(context.destination);
      noiseBuffer = context.createBuffer(1, context.sampleRate, context.sampleRate);
      const data = noiseBuffer.getChannelData(0);
      for (let i = 0; i < data.length; i++) { data[i] = Math.random() * 2 - 1; }
    }
    context.resume();
  }

  function envelope(peak, attack, decay, at) {
    const gain = context.createGain();
    gain.gain.setValueAtTime(0.0001, at);
    gain.gain.exponentialRampToValueAtTime(peak, at + attack);
    gain.gain.exponentialRampToValueAtTime(0.0001, at + attack + decay);
    gain.connect(master);
    return gain;
  }

  function tone(type, from, to, peak, decay, delay = 0) {
    const at = context.currentTime + delay;
    const oscillator = context.createOscillator();
    oscillator.type = type;
    oscillator.frequency.setValueAtTime(from, at);
    oscillator.frequency.exponentialRampToValueAtTime(to, at + decay);
    oscillator.connect(envelope(peak, 0.005, decay, at));
    oscillator.start(at);
    oscillator.stop(at + decay + 0.1);
  }

  function noise(filterType, from, to, peak, attack, decay, delay = 0) {
    const at = context.currentTime + delay;
    const source = context.createBufferSource();
    source.buffer = noiseBuffer;
    const filter = context.createBiquadFilter();
    filter.type = filterType;
    filter.Q.value = 0.9;
    filter.frequency.setValueAtTime(from, at);
    filter.frequency.exponentialRampToValueAtTime(to, at + attack + decay);
    source.connect(filter);
    filter.connect(envelope(peak, attack, decay, at));
    source.start(at, Math.random() * 0.3);
    source.stop(at + attack + decay + 0.05);
  }

  const sounds = {
    tick: () => tone('sine', 1500, 1200, 0.25, 0.05),
    click: () => { noise('highpass', 3000, 3000, 0.5, 0.001, 0.025); noise('highpass', 2200, 2200, 0.3, 0.001, 0.02, 0.07); },
    clock: () => { tone('triangle', 900, 700, 0.5, 0.05); tone('triangle', 650, 500, 0.4, 0.05, 0.5); },
    paper: () => { noise('bandpass', 1800, 4200, 0.5, 0.05, 0.16); noise('bandpass', 3800, 2200, 0.3, 0.03, 0.12, 0.13); },
    whoosh: () => noise('bandpass', 350, 1900, 0.6, 0.16, 0.34),
    thud: () => { tone('sine', 150, 55, 0.9, 0.18); noise('lowpass', 700, 200, 0.4, 0.002, 0.07); },
    stamp: () => { tone('sine', 190, 45, 1, 0.24); noise('lowpass', 2600, 300, 0.9, 0.002, 0.1); },
    error: () => { tone('square', 220, 205, 0.16, 0.16); tone('square', 165, 150, 0.16, 0.26, 0.17); },
    reject: () => { for (let i = 0; i < 9; i++) { tone('triangle', 260 - i * 8, 170, 0.28, 0.07, i * 0.05); } },
    success: () => { tone('sine', 660, 660, 0.35, 0.16); tone('sine', 990, 990, 0.35, 0.34, 0.12); },
    powerdown: () => tone('sawtooth', 320, 40, 0.28, 0.75),
    count: () => { for (let i = 0; i < 14; i++) { tone('sine', 900 + i * 35, 900 + i * 35, 0.16, 0.03, i * 0.06); } }
  };

  return {
    names: Object.keys(sounds),
    unlock,
    play(name) { if (enabled && context) { sounds[name](); } },
    toggle() { enabled = !enabled; return enabled; }
  };
})();
