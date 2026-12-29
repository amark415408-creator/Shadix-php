import React, { useState } from 'react';
import { Download, Smartphone, X } from 'lucide-react';
import { usePWAInstall } from '../hooks/usePWAInstall';

interface PWAInstallButtonProps {
  compact?: boolean;
}

export function PWAInstallButton({ compact = false }: PWAInstallButtonProps) {
  const { isInstallable, isInstalled, isIOS, install } = usePWAInstall();
  const [showIOSGuide, setShowIOSGuide] = useState(false);

  if (isInstalled) {
    return null;
  }

  if (isInstallable) {
    return (
      <button
        type="button"
        onClick={install}
        aria-label="Install SHADIX ESPORTS App"
        className={`inline-flex items-center gap-1.5 rounded-lg border border-[#A855F7]/60 bg-[#9333EA]/20 font-semibold text-[#E9D5FF] hover:bg-[#9333EA]/35 hover:text-white transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
          compact ? 'px-2.5 py-2 text-xs min-h-[38px]' : 'px-3.5 py-2 text-xs min-h-[40px]'
        }`}
      >
        <Download className="h-3.5 w-3.5 text-[#C084FC]" />
        <span>Install App</span>
      </button>
    );
  }

  if (isIOS) {
    return (
      <>
        <button
          type="button"
          onClick={() => setShowIOSGuide(true)}
          className={`inline-flex items-center gap-1.5 rounded-lg border border-[#A855F7]/50 bg-[#9333EA]/15 font-semibold text-[#E9D5FF] hover:bg-[#9333EA]/30 transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
            compact ? 'px-2.5 py-2 text-xs min-h-[38px]' : 'px-3.5 py-2 text-xs min-h-[40px]'
          }`}
        >
          <Smartphone className="h-3.5 w-3.5 text-[#C084FC]" />
          <span>Get App</span>
        </button>

        {showIOSGuide && (
          <div
            role="dialog"
            aria-modal="true"
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
          >
            <div className="relative w-full max-w-sm rounded-2xl neon-card bg-[#100B1D] p-6">
              <button
                type="button"
                onClick={() => setShowIOSGuide(false)}
                aria-label="Close install instructions"
                className="absolute right-4 top-4 text-[#A78BFA] hover:text-white cursor-pointer"
              >
                <X className="h-5 w-5" />
              </button>
              <h3 className="font-display text-2xl font-bold text-white pr-6">
                Install SHADIX ESPORTS
              </h3>
              <p className="mt-2 text-sm text-[#DDD6FE] leading-relaxed">
                1. Tap the <strong>Share</strong> button in Safari&apos;s toolbar.
                <br />
                2. Scroll down and tap <strong>Add to Home Screen</strong>.
                <br />
                3. Tap <strong>Add</strong> to launch SHADIX in fullscreen app mode.
              </p>
              <button
                type="button"
                onClick={() => setShowIOSGuide(false)}
                className="neon-btn mt-5 w-full rounded-lg py-2.5 text-sm font-semibold text-white cursor-pointer"
              >
                Got It
              </button>
            </div>
          </div>
        )}
      </>
    );
  }

  return null;
}
