import React, { useEffect, useState } from 'react';
import { WifiOff } from 'lucide-react';

export function OfflineIndicator() {
  const [isOnline, setIsOnline] = useState(
    typeof navigator !== 'undefined' ? navigator.onLine : true,
  );

  useEffect(() => {
    const onOnline = () => setIsOnline(true);
    const onOffline = () => setIsOnline(false);

    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);

    return () => {
      window.removeEventListener('online', onOnline);
      window.removeEventListener('offline', onOffline);
    };
  }, []);

  if (isOnline) return null;

  return (
    <div
      role="status"
      className="fixed bottom-4 left-4 z-50 flex items-center gap-2 rounded-xl border border-[#F59E0B]/50 bg-[#1B1306]/95 px-3.5 py-2 text-xs font-semibold text-[#FDE68A] shadow-xl backdrop-blur-sm"
    >
      <WifiOff className="h-3.5 w-3.5 text-[#F59E0B]" />
      Offline Mode — Showing cached content.
    </div>
  );
}
