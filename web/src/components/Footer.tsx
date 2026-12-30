import Link from "next/link";
import type { Category } from "@/lib/api";

const LINKS = [
  ["/kategori", "Jelajah kategori"],
  ["/cosplayer", "Cosplayer terbaik"],
  ["/peringkat", "Top 24 jam"],
  ["/video", "Video cosplay"],
];

export function Footer({ categories }: { categories: Category[] }) {
  return (
    <footer className="mt-4 border-t border-line bg-panel">
      <div className="mx-auto grid max-w-3xl gap-6 px-3 py-6 text-sm sm:grid-cols-3">
        <div>
          <h2 className="mb-2 font-bold">Tentang TunaCosplay</h2>
          <p className="text-muted">Galeri set foto dan video cosplayer.</p>
        </div>
        <nav aria-label="Tautan cepat">
          <h2 className="mb-2 font-bold">Tautan cepat</h2>
          <ul className="grid gap-1.5">
            {LINKS.map(([href, label]) => (
              <li key={href}><Link href={href} className="text-muted hover:text-sky">{label}</Link></li>
            ))}
          </ul>
        </nav>
        {categories.length > 0 && (
          <nav aria-label="Semua kategori">
            <h2 className="mb-2 font-bold">Kategori</h2>
            <ul className="grid gap-1.5">
              {categories.map((category) => (
                <li key={category.slug}><Link href={`/kategori/${category.slug}`} className="text-muted hover:text-sky">{category.name}</Link></li>
              ))}
            </ul>
          </nav>
        )}
      </div>
    </footer>
  );
}
