import json from '@rollup/plugin-json';
import terser from '@rollup/plugin-terser';
import { manifestVersion, pickerName } from './build/assets.js';

const script = `media/js/${pickerName(manifestVersion())}`;
// YOOtheme injects a deferred classic script into the Customizer.
const output = { format: 'iife', sourcemap: false };

export default {
  input: 'build/media_source/plg_system_yooswjprojects/js/projects-picker.es6.js',
  output: [
    { ...output, file: `${script}.js` },
    { ...output, file: `${script}.min.js`, plugins: [terser()] },
  ],
  plugins: [json({ namedExports: false })],
};
