import { useEffect, useRef, useState } from 'react';
import { Html5Qrcode } from 'html5-qrcode';
import Modal from './Modal';

const REGION_ID = 'barcode-scanner-region';

export default function BarcodeScannerModal({ open, onClose, onDetected }) {
  const scannerRef = useRef(null);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!open) return undefined;

    setError('');
    const scanner = new Html5Qrcode(REGION_ID);
    scannerRef.current = scanner;
    let stopped = false;

    scanner
      .start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 150 } },
        (decodedText) => {
          if (stopped) return;
          stopped = true;
          onDetected(decodedText);
        },
        () => {} // ignore per-frame decode failures
      )
      .catch(() => setError('Could not access the camera. Check permissions and try again.'));

    return () => {
      stopped = true;
      scanner.stop().then(() => scanner.clear()).catch(() => {});
    };
  }, [open, onDetected]);

  return (
    <Modal title="Scan Barcode" open={open} onClose={onClose}>
      <div className="space-y-3">
        {error && <p className="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{error}</p>}
        <div id={REGION_ID} className="rounded-lg overflow-hidden" />
        <p className="text-xs text-gray-500">Point your camera at a product barcode to add it automatically.</p>
      </div>
    </Modal>
  );
}
