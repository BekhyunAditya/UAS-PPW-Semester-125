import React from 'react';
import { Link } from 'react-router-dom';

interface BrandLogoProps {
  variant?: 'dark' | 'light';
  size?: 'sm' | 'md' | 'lg';
  to?: string;
}

export const BrandLogo: React.FC<BrandLogoProps> = ({
  variant = 'dark',
  size = 'md',
  to = '/',
}) => {
  const textColor = variant === 'light' ? 'text-white' : 'text-[#171717]';
  const accentColor = variant === 'light' ? 'text-[#F5D45F]' : 'text-[#D9381E]';
  const sizeClass =
    size === 'lg' ? 'text-2xl sm:text-3xl' : size === 'sm' ? 'text-lg' : 'text-xl';
  const markSize =
    size === 'lg'
      ? { width: 28, height: 38, className: 'h-9 w-auto' }
      : size === 'sm'
      ? { width: 20, height: 27, className: 'h-6 w-auto' }
      : { width: 24, height: 33, className: 'h-8 w-auto' };

  const content = (
    <span className="inline-flex items-center gap-2.5 group">
      <span className="inline-flex items-center justify-center rounded-lg bg-white/95 p-0.5 border border-[#E5E4DE]">
        <img
          src="/logo-mark.png"
          alt=""
          width={markSize.width}
          height={markSize.height}
          className={`${markSize.className} object-contain`}
        />
      </span>
      <span className={`font-display font-bold tracking-tight ${sizeClass} ${textColor}`}>
        TripStay<span className={accentColor}>.</span>
      </span>
    </span>
  );

  if (!to) return content;
  return (
    <Link to={to} className="inline-flex items-center rounded-lg" aria-label="Beranda TripStay">
      {content}
    </Link>
  );
};
