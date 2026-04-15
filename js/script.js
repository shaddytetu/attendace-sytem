function generateQRCode(elementId, text) {
    document.getElementById(elementId).innerHTML = '';
    new QRCode(document.getElementById(elementId), {
        text: text,
        width: 200,
        height: 200
    });
}

function startScanner(onSuccess) {
    const html5QrCode = new Html5Qrcode("qr-reader");
    const config = { fps: 10, qrbox: { width: 250, height: 250 } };
    html5QrCode.start({ facingMode: "environment" }, config, (decodedText) => {
        html5QrCode.stop();
        onSuccess(decodedText);
    }, (error) => {});
}

$(document).ready(function() {
    $('#scanQrModal').on('shown.bs.modal', function () {
        startScanner((sessionCode) => {
            $('#session_code').val(sessionCode);
            $('#scanQrModal').modal('hide');
            $('#markForm').submit();
        });
    });
});