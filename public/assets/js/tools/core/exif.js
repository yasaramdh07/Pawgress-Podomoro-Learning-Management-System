/**
 * Pembaca orientasi EXIF JPEG murni tanpa akses DOM.
 * Mengembalikan nilai orientasi EXIF 1..8 (bawaan 1 bila tidak ada EXIF atau berkas rusak).
 */

function toUint8(buffer) {
  if (buffer instanceof Uint8Array) {
    return buffer;
  }
  if (buffer instanceof ArrayBuffer) {
    return new Uint8Array(buffer);
  }
  if (ArrayBuffer.isView(buffer)) {
    return new Uint8Array(buffer.buffer, buffer.byteOffset, buffer.byteLength);
  }
  return new Uint8Array(0);
}

function readU16(bytes, offset, littleEndian) {
  if (offset < 0 || offset + 2 > bytes.length) {
    return null;
  }
  return littleEndian
    ? (bytes[offset] | (bytes[offset + 1] << 8))
    : ((bytes[offset] << 8) | bytes[offset + 1]);
}

function readU32(bytes, offset, littleEndian) {
  if (offset < 0 || offset + 4 > bytes.length) {
    return null;
  }
  if (littleEndian) {
    return (
      bytes[offset] |
      (bytes[offset + 1] << 8) |
      (bytes[offset + 2] << 16) |
      (bytes[offset + 3] * 0x1000000)
    );
  }
  return (
    (bytes[offset] * 0x1000000) +
    ((bytes[offset + 1] << 16) | (bytes[offset + 2] << 8) | bytes[offset + 3])
  );
}

/**
 * Baca tag EXIF Orientation (0x0112) dari byte berkas JPEG.
 *
 * @param {Uint8Array|ArrayBuffer} input
 * @returns {1|2|3|4|5|6|7|8}
 */
export function readJpegExifOrientation(input) {
  const bytes = toUint8(input);

  // Header SOI JPEG wajib FF D8
  if (bytes.length < 4 || bytes[0] !== 0xff || bytes[1] !== 0xd8) {
    return 1;
  }

  let offset = 2;

  while (offset + 1 < bytes.length) {
    if (bytes[offset] !== 0xff) {
      return 1;
    }

    // Lewati byte pengisi 0xFF beruntun
    while (offset < bytes.length && bytes[offset] === 0xff) {
      offset += 1;
    }
    if (offset >= bytes.length) {
      return 1;
    }

    const marker = bytes[offset];
    offset += 1;

    // EOI (D9) atau SOS (DA): data gambar dimulai, header metadata selesai
    if (marker === 0xd9 || marker === 0xda) {
      return 1;
    }

    // Marker berdiri sendiri tanpa panjang segmen
    if (marker === 0x01 || (marker >= 0xd0 && marker <= 0xd8)) {
      continue;
    }

    const segLength = readU16(bytes, offset, false);
    if (segLength === null || segLength < 2 || offset + segLength > bytes.length) {
      return 1;
    }

    // Segmen APP1 (0xE1) yang diawali "Exif\0\0"
    if (marker === 0xe1 && segLength >= 16) {
      const exifStart = offset + 2;
      const isExifHeader =
        bytes[exifStart] === 0x45 &&     // E
        bytes[exifStart + 1] === 0x78 && // x
        bytes[exifStart + 2] === 0x69 && // i
        bytes[exifStart + 3] === 0x66 && // f
        bytes[exifStart + 4] === 0x00 &&
        bytes[exifStart + 5] === 0x00;

      if (isExifHeader) {
        const tiffStart = exifStart + 6;
        const segEnd = offset + segLength;

        if (tiffStart + 8 > segEnd) {
          return 1;
        }

        const b0 = bytes[tiffStart];
        const b1 = bytes[tiffStart + 1];
        let littleEndian = false;

        if (b0 === 0x49 && b1 === 0x49) {
          littleEndian = true; // "II" (Intel)
        } else if (b0 === 0x4d && b1 === 0x4d) {
          littleEndian = false; // "MM" (Motorola)
        } else {
          return 1;
        }

        const tiffMagic = readU16(bytes, tiffStart + 2, littleEndian);
        if (tiffMagic !== 0x002a) {
          return 1;
        }

        const ifdRelOffset = readU32(bytes, tiffStart + 4, littleEndian);
        if (ifdRelOffset === null || ifdRelOffset < 8) {
          return 1;
        }

        const ifdStart = tiffStart + ifdRelOffset;
        if (ifdStart + 2 > segEnd) {
          return 1;
        }

        const entryCount = readU16(bytes, ifdStart, littleEndian);
        if (entryCount === null) {
          return 1;
        }

        for (let i = 0; i < entryCount; i += 1) {
          const entryOffset = ifdStart + 2 + i * 12;
          if (entryOffset + 12 > segEnd) {
            return 1;
          }

          const tag = readU16(bytes, entryOffset, littleEndian);
          if (tag === 0x0112) {
            const fieldType = readU16(bytes, entryOffset + 2, littleEndian);
            const val = fieldType === 4
              ? readU32(bytes, entryOffset + 8, littleEndian)
              : readU16(bytes, entryOffset + 8, littleEndian);
            if (val !== null && val >= 1 && val <= 8) {
              return /** @type {1|2|3|4|5|6|7|8} */ (val);
            }
            return 1;
          }
        }

        return 1;
      }
    }

    offset += segLength;
  }

  return 1;
}

/**
 * Apakah orientasi EXIF memerlukan transformasi piksel (selain 1).
 *
 * @param {number} orientation
 * @returns {boolean}
 */
export function needsExifTransform(orientation) {
  return Number.isInteger(orientation) && orientation >= 2 && orientation <= 8;
}
