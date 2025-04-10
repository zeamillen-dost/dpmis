// custom-editor.js
import ClassicEditorBase from '@ckeditor/ckeditor5-editor-classic/src/classiceditor'
import Essentials from '@ckeditor/ckeditor5-essentials/src/essentials'
import Bold from '@ckeditor/ckeditor5-basic-styles/src/bold'
import Italic from '@ckeditor/ckeditor5-basic-styles/src/italic'
// import FontColor from '@ckeditor/ckeditor5-font/src/fontcolor'
// import FontBackgroundColor from '@ckeditor/ckeditor5-font/src/fontbackgroundcolor'
// import Alignment from '@ckeditor/ckeditor5-alignment/src/alignment'
import UploadAdapter from '@ckeditor/ckeditor5-adapter-ckfinder/src/uploadadapter'
// (add all other needed plugins)

export default class CustomEditor extends ClassicEditorBase {}

CustomEditor.builtinPlugins = [
  Essentials,
  Bold,
  Italic,
  // FontColor,
  // FontBackgroundColor,
  // Alignment,
  UploadAdapter,
  // ... more
]

CustomEditor.defaultConfig = {
  toolbar: [ 'bold', 'italic', 'fontColor', 'alignment', 'uploadImage', 'undo', 'redo' ],
  language: 'en',
}
