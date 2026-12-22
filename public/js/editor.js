// Rich text editor (CKEditor 5). Images go to the media library.
class LibraryUpload {
  constructor(loader) { this.loader = loader; }
  async upload() {
    const [item] = await uploadImages([await this.loader.file]);
    return { default: item.url };
  }
  abort() {}
}
// CKEditor calls plugins with "new", so this cannot be an arrow function.
function LibraryUploadPlugin(editor) {
  editor.plugins.get('FileRepository').createUploadAdapter = loader => new LibraryUpload(loader);
}
document.querySelectorAll('textarea[data-editor]').forEach(area => {
  ClassicEditor.create(area, {
    extraPlugins: [LibraryUploadPlugin],
    toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'uploadImage', 'mediaEmbed', '|', 'undo', 'redo'],
    heading: { options: [
      { model: 'paragraph', title: 'Paragraph', class: '' },
      { model: 'heading2', view: 'h2', title: 'Heading 2', class: '' },
      { model: 'heading3', view: 'h3', title: 'Heading 3', class: '' },
    ] },
    image: { toolbar: ['imageTextAlternative', 'toggleImageCaption'] },
  }).then(editor => {
    let ready = false;
    setTimeout(() => { ready = true; }, 0);
    editor.model.document.on('change:data', () => { if (ready) dirty = true; });
  }).catch(error => { console.error(error); });
});
