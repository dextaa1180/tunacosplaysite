import type { Metadata, Viewport } from "next";
import { Plus_Jakarta_Sans } from "next/font/google";
import Image from "next/image";
import Link from "next/link";
import { connection } from "next/server";
import { Gamepad2, Sparkles, Tv } from "lucide-react";
import { Footer } from "@/components/Footer";
import { BottomNav, NavPills } from "@/components/Nav";
import { VisitTracker } from "@/components/VisitTracker";
import { getCategories, type Category } from "@/lib/api";
import "./globals.css";

const jakarta = Plus_Jakarta_Sans({ subsets: ["latin"], variable: "--font-jakarta" });

export const metadata: Metadata = {
  title: { default: "TunaCosplay, galeri cosplayer", template: "%s | TunaCosplay" },
  description: "Galeri set foto dan video cosplayer yang dikelola TunaCosplay.",
};

export const viewport: Viewport = { themeColor: "#070a12", viewportFit: "cover" };

const ICONS = [Gamepad2, Tv, Sparkles];

async function headerCategories(): Promise<Category[]> {
  await connection();
  try {
    return await getCategories();
  } catch {
    // Header tetap tampil walau API mati; halaman sendiri yang menampilkan errornya.
    return [];
  }
}

export default async function RootLayout({ children }: LayoutProps<"/">) {
  const categories = await headerCategories();

  return (
    <html lang="id" className={jakarta.variable}>
      <body className="pb-20 font-sans antialiased">
        <header className="border-b border-line bg-panel">
          <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-3 py-3">
            <Link href="/" className="flex items-center gap-2.5 text-xl font-extrabold">
              <Image src="/mascot.png" alt="" width={48} height={48} loading="eager" />
              TunaCosplay
            </Link>
            <nav aria-label="Kategori pilihan" className="order-3 flex w-full justify-around md:order-none md:w-auto md:gap-6">
              {categories.slice(0, 3).map((category, i) => {
                const Icon = ICONS[i % ICONS.length];
                return (
                  <Link key={category.slug} href={`/kategori/${category.slug}`} className="flex flex-col items-center gap-0.5 text-sm font-bold hover:text-sky">
                    <Icon size={20} className="text-sky" aria-hidden />
                    {category.name}
                  </Link>
                );
              })}
            </nav>
            <form action="/cari" className="flex gap-1.5">
              <input type="search" name="q" required maxLength={100} placeholder="Cari set" aria-label="Cari set, cosplayer, atau karakter"
                className="w-36 rounded-md border border-line bg-raised px-3 py-2 text-sm sm:w-48" />
              <button className="button">Cari</button>
            </form>
          </div>
          <div className="border-t border-line">
            <div className="mx-auto max-w-3xl px-3"><NavPills /></div>
          </div>
        </header>
        <main className="mx-auto grid max-w-3xl grid-cols-1 gap-4 px-3 py-4">{children}</main>
        <Footer categories={categories} />
        <BottomNav />
        <VisitTracker />
      </body>
    </html>
  );
}
