// tiga desain kaos Re-Run (public/brand/collage.webp).
export default function BrandCollage({ className = '' }) {
  return (
    <img
      src="/brand/collage.webp"
      alt=""
      aria-hidden="true"
      draggable={false}
      className={`brand-collage ${className}`.trim()}
    />
  );
}
