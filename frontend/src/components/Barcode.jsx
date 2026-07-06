import { useEffect, useRef } from 'react';
import JsBarcode from 'jsbarcode';

export default function Barcode({ value, height = 40, fontSize = 12 }) {
  const ref = useRef(null);

  useEffect(() => {
    if (ref.current && value) {
      try {
        JsBarcode(ref.current, value, { format: 'CODE128', displayValue: true, height, fontSize, margin: 6 });
      } catch {
        // ignore invalid barcode values
      }
    }
  }, [value, height, fontSize]);

  return <svg ref={ref} />;
}
