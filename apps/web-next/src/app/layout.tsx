import type { Metadata } from 'next';
import Link from 'next/link';
import './globals.css';

export const metadata: Metadata = {
  title: process.env.NEXT_PUBLIC_APP_NAME ?? 'CodeQuest Study Hub',
  description: 'Multi-stack software engineering study hub powered by Laravel, Next.js, Express, and ASP.NET Core.',
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body className="min-h-screen antialiased">
        <header className="border-b border-zinc-200 bg-white">
          <div className="mx-auto flex max-w-6xl items-center justify-between px-5 py-3.5">
            <Link href="/" className="text-sm font-bold tracking-tight text-zinc-900">
              {process.env.NEXT_PUBLIC_APP_NAME ?? 'CodeQuest Study Hub'}
            </Link>
            <nav className="flex flex-wrap items-center gap-4 text-xs font-medium text-zinc-600" aria-label="Primary navigation">
              <Link href="/" className="hover:text-zinc-900">Dashboard</Link>
              <Link href="/roadmaps/essential-swe-fundamentals" className="hover:text-zinc-900">SWE Roadmap</Link>
              <Link href="/roadmaps/php-laravel" className="hover:text-zinc-900">PHP + Laravel</Link>
              <Link href="/roadmaps/javascript-nextjs" className="hover:text-zinc-900">Next.js</Link>
              <Link href="/roadmaps/javascript-react" className="hover:text-zinc-900">React</Link>
              <Link href="/roadmaps/javascript-express" className="hover:text-zinc-900">Express.js</Link>
              <Link href="/roadmaps/csharp-aspnetcore" className="hover:text-zinc-900">C# .NET</Link>
              <Link href="/resources" className="hover:text-zinc-900">Resources</Link>
            </nav>
          </div>
        </header>
        <main className="mx-auto max-w-6xl px-5 py-8">{children}</main>
      </body>
    </html>
  );
}
