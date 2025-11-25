/**
 * Generates a ding-dong doorbell sound using Web Audio API
 * @returns Audio buffer containing the doorbell sound
 */
export function generateDingDongSound(): AudioBuffer {
  const audioContext = new (window.AudioContext || (window as any).webkitAudioContext)();
  const sampleRate = audioContext.sampleRate;
  const duration = 5; // 5 seconds
  const numSamples = sampleRate * duration;
  const audioBuffer = audioContext.createBuffer(1, numSamples, sampleRate);
  const channelData = audioBuffer.getChannelData(0);

  // Generate ding-dong pattern
  for (let i = 0; i < numSamples; i++) {
    const t = i / sampleRate;
    let sample = 0;

    // First "ding" - E5 (~659 Hz) at 0s
    if (t < 0.8) {
      const envelope = Math.exp(-5 * t);
      sample += Math.sin(2 * Math.PI * 659.25 * t) * envelope * 0.4;
    }

    // First "dong" - C5 (~523 Hz) at 0.15s
    if (t >= 0.15 && t < 1.2) {
      const t1 = t - 0.15;
      const envelope = Math.exp(-4 * t1);
      sample += Math.sin(2 * Math.PI * 523.25 * t1) * envelope * 0.4;
    }

    // Second "ding" at 1.5s
    if (t >= 1.5 && t < 2.3) {
      const t2 = t - 1.5;
      const envelope = Math.exp(-5 * t2);
      sample += Math.sin(2 * Math.PI * 659.25 * t2) * envelope * 0.4;
    }

    // Second "dong" at 1.65s
    if (t >= 1.65 && t < 2.7) {
      const t3 = t - 1.65;
      const envelope = Math.exp(-4 * t3);
      sample += Math.sin(2 * Math.PI * 523.25 * t3) * envelope * 0.4;
    }

    // Third "ding" at 3.0s
    if (t >= 3.0 && t < 3.8) {
      const t4 = t - 3.0;
      const envelope = Math.exp(-5 * t4);
      sample += Math.sin(2 * Math.PI * 659.25 * t4) * envelope * 0.4;
    }

    // Third "dong" at 3.15s
    if (t >= 3.15 && t < 5.0) {
      const t5 = t - 3.15;
      const envelope = Math.exp(-4 * t5);
      sample += Math.sin(2 * Math.PI * 523.25 * t5) * envelope * 0.4;
    }

    channelData[i] = sample;
  }

  return audioBuffer;
}

/**
 * Encodes an audio buffer to WAV format
 * @param audioBuffer - The audio buffer to encode
 * @returns ArrayBuffer containing WAV file data
 */
function encodeWAV(audioBuffer: AudioBuffer): ArrayBuffer {
  const numChannels = 1;
  const sampleRate = audioBuffer.sampleRate;
  const format = 1; // PCM
  const bitDepth = 16;

  const bytesPerSample = bitDepth / 8;
  const blockAlign = numChannels * bytesPerSample;

  const data = audioBuffer.getChannelData(0);
  const dataLength = data.length * bytesPerSample;
  const buffer = new ArrayBuffer(44 + dataLength);
  const view = new DataView(buffer);

  // WAV header
  writeString(view, 0, 'RIFF');
  view.setUint32(4, 36 + dataLength, true);
  writeString(view, 8, 'WAVE');
  writeString(view, 12, 'fmt ');
  view.setUint32(16, 16, true);
  view.setUint16(20, format, true);
  view.setUint16(22, numChannels, true);
  view.setUint32(24, sampleRate, true);
  view.setUint32(28, sampleRate * blockAlign, true);
  view.setUint16(32, blockAlign, true);
  view.setUint16(34, bitDepth, true);
  writeString(view, 36, 'data');
  view.setUint32(40, dataLength, true);

  // Write audio data
  let offset = 44;
  for (let i = 0; i < data.length; i++) {
    const sample = Math.max(-1, Math.min(1, data[i]));
    view.setInt16(offset, sample < 0 ? sample * 0x8000 : sample * 0x7FFF, true);
    offset += 2;
  }

  return buffer;
}

/**
 * Writes a string to a DataView
 * @param view - The DataView to write to
 * @param offset - The offset to start writing at
 * @param string - The string to write
 */
function writeString(view: DataView, offset: number, string: string): void {
  for (let i = 0; i < string.length; i++) {
    view.setUint8(offset + i, string.charCodeAt(i));
  }
}

/**
 * Converts an ArrayBuffer to a base64 string
 * @param buffer - The ArrayBuffer to convert
 * @returns Base64 encoded string
 */
function arrayBufferToBase64(buffer: ArrayBuffer): string {
  const bytes = new Uint8Array(buffer);
  let binary = '';
  for (let i = 0; i < bytes.length; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary);
}

/**
 * Generates a ding-dong doorbell sound and returns it as a data URL
 * @returns Data URL containing the WAV audio
 */
export function generateDingDongAudio(): string {
  const audioBuffer = generateDingDongSound();
  const wavData = encodeWAV(audioBuffer);
  const base64 = arrayBufferToBase64(wavData);
  return 'data:audio/wav;base64,' + base64;
}
