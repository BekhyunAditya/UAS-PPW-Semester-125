import React, { useId, useRef, useState } from 'react';
import { Upload, Link2, Image as ImageIcon, Loader2 } from 'lucide-react';
import { api, ApiError } from '../services/api';

interface PresetOption {
  label: string;
  value: string;
}

interface ImagePickerFieldProps {
  label: string;
  value: string;
  onChange: (url: string) => void;
  presets: PresetOption[];
  fallbackSrc?: string;
}

type PickerTab = 'upload' | 'url' | 'preset';

export const ImagePickerField: React.FC<ImagePickerFieldProps> = ({
  label,
  value,
  onChange,
  presets,
  fallbackSrc = '/images/villa-sunset.jpg',
}) => {
  const inputId = useId();
  const fileRef = useRef<HTMLInputElement>(null);
  const isPreset = presets.some((p) => p.value === value);
  const [tab, setTab] = useState<PickerTab>(isPreset ? 'preset' : value ? 'url' : 'upload');
  const [uploading, setUploading] = useState(false);
  const [localError, setLocalError] = useState<string | null>(null);
  const [uploadSuccess, setUploadSuccess] = useState(false);

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setLocalError(null);
    setUploadSuccess(false);

    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowed.includes(file.type)) {
      setLocalError('Format gambar harus JPG, PNG, atau WebP.');
      return;
    }
    if (file.size > 3 * 1024 * 1024) {
      setLocalError('Ukuran file maksimal 3 MB.');
      return;
    }

    setUploading(true);
    try {
      const uploadedUrl = await api.uploadImage(file);
      onChange(uploadedUrl);
      setUploadSuccess(true);
    } catch (err) {
      setLocalError(err instanceof ApiError ? err.message : 'Gagal mengunggah gambar ke server.');
    } finally {
      setUploading(false);
      if (fileRef.current) {
        fileRef.current.value = '';
      }
    }
  };

  return (
    <div className="space-y-2.5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <label htmlFor={inputId} className="block text-xs font-semibold text-[#171717]">
          {label}
        </label>
        <div className="inline-flex rounded-lg border border-[#DDDDDD] bg-[#FAF9F6] p-0.5 text-[11px] font-semibold">
          <button
            type="button"
            onClick={() => setTab('upload')}
            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md transition-colors ${
              tab === 'upload' ? 'bg-[#171717] text-white' : 'text-[#525252] hover:text-[#171717]'
            }`}
          >
            <Upload className="w-3 h-3" aria-hidden="true" />
            Upload Lokal
          </button>
          <button
            type="button"
            onClick={() => setTab('url')}
            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md transition-colors ${
              tab === 'url' ? 'bg-[#171717] text-white' : 'text-[#525252] hover:text-[#171717]'
            }`}
          >
            <Link2 className="w-3 h-3" aria-hidden="true" />
            URL Web
          </button>
          <button
            type="button"
            onClick={() => setTab('preset')}
            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md transition-colors ${
              tab === 'preset' ? 'bg-[#171717] text-white' : 'text-[#525252] hover:text-[#171717]'
            }`}
          >
            <ImageIcon className="w-3 h-3" aria-hidden="true" />
            Galeri Bawaan
          </button>
        </div>
      </div>

      {tab === 'upload' && (
        <div className="p-3 rounded-xl border border-dashed border-[#949490] bg-[#FAF9F6] space-y-2">
          <input
            ref={fileRef}
            id={inputId}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            onChange={handleFileChange}
            disabled={uploading}
            className="block w-full text-xs text-[#525252] file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#171717] file:text-white hover:file:bg-[#2c2c2c] cursor-pointer"
          />
          <p className="text-[11px] text-[#525252]">
            {uploading ? (
              <span className="inline-flex items-center gap-1.5 font-semibold text-[#171717]">
                <Loader2 className="w-3.5 h-3.5 animate-spin" aria-hidden="true" />
                Mengunggah foto ke server...
              </span>
            ) : (
              'Format JPG, PNG, atau WebP (maks. 3 MB).'
            )}
          </p>
        </div>
      )}

      {tab === 'url' && (
        <div className="space-y-1">
          <input
            id={inputId}
            type="text"
            value={value}
            onChange={(e) => {
              setLocalError(null);
              setUploadSuccess(false);
              onChange(e.target.value);
            }}
            placeholder="https://contoh.com/foto.jpg atau /images/..."
            className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm"
          />
          <p className="text-[11px] text-[#525252]">Masukkan URL gambar publik (https://) atau path aset lokal.</p>
        </div>
      )}

      {tab === 'preset' && (
        <select
          id={inputId}
          value={isPreset ? value : presets[0]?.value || ''}
          onChange={(e) => {
            setLocalError(null);
            setUploadSuccess(false);
            onChange(e.target.value);
          }}
          className="w-full px-3.5 py-2.5 rounded-xl border border-[#949490] text-sm bg-white"
        >
          {presets.map((p) => (
            <option key={p.value} value={p.value}>
              {p.label}
            </option>
          ))}
        </select>
      )}

      {localError && <p className="text-xs font-semibold text-[#C22D15]">{localError}</p>}
      {uploadSuccess && !localError && (
        <p className="text-xs font-semibold text-[#1E7A4C]">Foto berhasil diunggah dan siap disimpan.</p>
      )}

      {value && (
        <div className="flex items-center gap-3 p-2.5 rounded-xl border border-[#E5E4DE] bg-white">
          <img
            src={value}
            alt="Preview sampul"
            width={72}
            height={52}
            onError={(e) => {
              e.currentTarget.src = fallbackSrc;
            }}
            className="w-[72px] h-[52px] rounded-lg object-cover shrink-0 bg-[#F5F2EC]"
          />
          <div className="min-w-0 flex-1">
            <p className="text-[11px] font-bold text-[#171717]">Preview Foto Terpilih</p>
            <p className="text-[11px] text-[#525252] truncate">{value}</p>
          </div>
        </div>
      )}
    </div>
  );
};
