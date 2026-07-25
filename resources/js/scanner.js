// Continuously decodes barcodes/QR codes from a live camera feed. Returns { stop() } so the
// caller can release the camera as soon as the scanner modal closes — leaving a camera stream
// open after the user is done is both a privacy problem and a battery drain on mobile.
window.startBarcodeScanner = async function (videoEl, { onDetect }) {
    const { BrowserMultiFormatReader } = await import('@zxing/browser');
    const reader = new BrowserMultiFormatReader();
    let stopped = false;

    const controls = await reader.decodeFromVideoDevice(undefined, videoEl, (result) => {
        if (result && ! stopped) {
            onDetect(result.getText());
        }
    });

    return {
        stop() {
            stopped = true;
            controls.stop();
        },
    };
};
