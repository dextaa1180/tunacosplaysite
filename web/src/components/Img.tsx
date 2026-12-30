/* eslint-disable @next/next/no-img-element -- gambar dilayani langsung oleh Laravel/Nginx */
export function Img({ src, alt, className, eager }: { src: string | null; alt: string; className?: string; eager?: boolean }) {
  if (!src) return <div className={`bg-raised ${className ?? ""}`} />;
  return <img src={src} alt={alt} className={className} loading={eager ? "eager" : "lazy"} decoding="async" />;
}
