// Tạo giọng đọc cho bài thuyết trình từ narration.js. Không cần cài thêm thư viện (Node 18 trở lên).
//   node make-voice.mjs                     giọng ElevenLabs, đọc khóa từ biến ELEVENLABS_API_KEY hoặc file .env cùng thư mục
//   node make-voice.mjs --voices            liệt kê các giọng trong tài khoản
//   node make-voice.mjs --only timeout,end  chỉ tạo lại vài cảnh
//   node make-voice.mjs --macos             giọng Linh có sẵn trên máy Mac, dùng tạm khi chưa có khóa
import { execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(fileURLToPath(import.meta.url));
const AUDIO = join(ROOT, 'audio');
const MANIFEST = join(AUDIO, 'manifest.js');
const API = 'https://api.elevenlabs.io';
const MODEL = 'eleven_v4';
const GAP_SECONDS = 0.35;
const MACOS_SAMPLE_RATE = 22050;

const args = process.argv.slice(2);
const only = args.includes('--only') ? args[args.indexOf('--only') + 1].split(',') : null;

const globalWindow = {};
new Function('window', readFileSync(join(ROOT, 'narration.js'), 'utf8'))(globalWindow);
const scenes = globalWindow.NARRATION;

function loadEnv() {
  const file = join(ROOT, '.env');
  if (!existsSync(file)) { return; }
  for (const line of readFileSync(file, 'utf8').split('\n')) {
    const match = line.match(/^\s*([A-Z_]+)\s*=\s*["']?(.*?)["']?\s*$/);
    if (match && !process.env[match[1]]) { process.env[match[1]] = match[2]; }
  }
}

function readManifest() {
  if (!existsSync(MANIFEST)) { return {}; }
  const holder = {};
  new Function('window', readFileSync(MANIFEST, 'utf8'))(holder);
  return holder.VOICE || {};
}

function saveManifest(manifest) {
  writeFileSync(MANIFEST, `// File sinh tự động bởi make-voice.mjs, không sửa tay.\nwindow.VOICE = ${JSON.stringify(manifest, null, 1)};\n`);
}

async function request(path, options = {}) {
  const response = await fetch(API + path, { ...options, headers: { 'xi-api-key': process.env.ELEVENLABS_API_KEY, 'Content-Type': 'application/json' } });
  if (!response.ok) {
    const body = (await response.text()).slice(0, 600);
    throw new Error(`ElevenLabs trả về ${response.status}: ${body}`);
  }
  return response.json();
}

async function listVoices() {
  const { voices } = await request('/v2/voices?page_size=100');
  return voices;
}

async function pickVoice() {
  if (process.env.ELEVENLABS_VOICE_ID) { return process.env.ELEVENLABS_VOICE_ID; }
  const voices = await listVoices();
  const speaksVietnamese = (voice) => voice.labels?.language === 'vi' || (voice.verified_languages || []).some((item) => item.language === 'vi');
  const voice = voices.find(speaksVietnamese) || voices[0];
  if (!voice) { throw new Error('Tài khoản chưa có giọng nào. Thêm một giọng trong mục Voices rồi chạy lại.'); }
  console.log(`Tự chọn giọng: ${voice.name} (${voice.voice_id}). Muốn đổi thì đặt ELEVENLABS_VOICE_ID trong .env`);
  return voice.voice_id;
}

async function elevenLabs(scene, voiceId) {
  const result = await request('/v1/text-to-dialogue/with-timestamps?output_format=mp3_44100_128', {
    method: 'POST',
    body: JSON.stringify({
      model_id: MODEL,
      language_code: 'vi',
      inputs: scene.beats.map((beat) => ({ text: beat.say || beat.text, voice_id: voiceId }))
    })
  });
  const file = `${scene.id}.mp3`;
  writeFileSync(join(AUDIO, file), Buffer.from(result.audio_base64, 'base64'));
  // Một câu có thể bị tách thành nhiều đoạn, lấy mốc sớm nhất làm lúc bắt đầu câu
  const starts = scene.beats.map((_, index) => {
    const times = result.voice_segments.filter((segment) => segment.dialogue_input_index === index).map((segment) => segment.start_time_seconds);
    if (!times.length) { throw new Error(`Thiếu mốc thời gian cho câu ${index + 1} của cảnh ${scene.id}`); }
    return Math.min(...times);
  });
  return { src: `audio/${file}`, starts, end: Math.max(...result.voice_segments.map((segment) => segment.end_time_seconds)), by: 'elevenlabs' };
}

function pcmOf(wav) {
  let offset = 12;
  while (offset < wav.length) {
    const size = wav.readUInt32LE(offset + 4);
    if (wav.toString('ascii', offset, offset + 4) === 'data') { return wav.subarray(offset + 8, offset + 8 + size); }
    offset += 8 + size + (size % 2);
  }
  throw new Error('File WAV không có dữ liệu âm thanh');
}

function wavOf(pcm) {
  const header = Buffer.alloc(44);
  header.write('RIFF', 0); header.writeUInt32LE(36 + pcm.length, 4); header.write('WAVEfmt ', 8);
  header.writeUInt32LE(16, 16); header.writeUInt16LE(1, 20); header.writeUInt16LE(1, 22);
  header.writeUInt32LE(MACOS_SAMPLE_RATE, 24); header.writeUInt32LE(MACOS_SAMPLE_RATE * 2, 28);
  header.writeUInt16LE(2, 32); header.writeUInt16LE(16, 34); header.write('data', 36); header.writeUInt32LE(pcm.length, 40);
  return Buffer.concat([header, pcm]);
}

function macos(scene) {
  const temp = mkdtempSync(join(tmpdir(), 'voice-'));
  const silence = Buffer.alloc(Math.round(GAP_SECONDS * MACOS_SAMPLE_RATE) * 2);
  const starts = [];
  let pcm = Buffer.alloc(0);
  scene.beats.forEach((beat, index) => {
    const part = join(temp, `${index}.wav`);
    execFileSync('say', ['-v', 'Linh', '-r', '185', '-o', part, `--data-format=LEI16@${MACOS_SAMPLE_RATE}`, beat.say || beat.text]);
    starts.push(pcm.length / 2 / MACOS_SAMPLE_RATE);
    pcm = Buffer.concat([pcm, pcmOf(readFileSync(part)), silence]);
  });
  const wav = join(temp, 'scene.wav');
  writeFileSync(wav, wavOf(pcm));
  const file = `${scene.id}.m4a`;
  execFileSync('afconvert', ['-f', 'm4af', '-d', 'aac', '-b', '64000', wav, join(AUDIO, file)]);
  rmSync(temp, { recursive: true });
  return { src: `audio/${file}`, starts, end: pcm.length / 2 / MACOS_SAMPLE_RATE, by: 'macos' };
}

async function main() {
  loadEnv();
  const useMacos = args.includes('--macos');
  if (!useMacos && !process.env.ELEVENLABS_API_KEY) {
    throw new Error('Chưa có ELEVENLABS_API_KEY. Tạo file .env cùng thư mục với dòng ELEVENLABS_API_KEY=...');
  }
  if (args.includes('--voices')) {
    for (const voice of await listVoices()) { console.log(`${voice.voice_id}  ${voice.name}  ${Object.values(voice.labels || {}).join(', ')}`); }
    return;
  }
  const voiceId = useMacos ? null : await pickVoice();
  const manifest = readManifest();
  for (const scene of scenes.filter((item) => !only || only.includes(item.id))) {
    manifest[scene.id] = useMacos ? macos(scene) : await elevenLabs(scene, voiceId);
    // Lưu sau từng cảnh: lỗi giữa chừng vẫn giữ được các cảnh đã trả tiền
    saveManifest(manifest);
    console.log(`${scene.id}: ${manifest[scene.id].end.toFixed(1)} giây`);
  }
  // File gộp chứa sẵn tiếng nên phải dựng lại mỗi khi đổi giọng
  console.log(execFileSync(process.execPath, [join(ROOT, 'build-single.mjs')], { encoding: 'utf8' }).trim());
}

main().catch((error) => { console.error(error.message); process.exit(1); });
