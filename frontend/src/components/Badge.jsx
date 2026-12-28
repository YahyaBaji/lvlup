import { cn } from './utils';

export function Badge({ children, className = '', variant = 'default' }) {
  const variants = {
    default: 'bg-gray-700 text-gray-200',
    primary: 'bg-purple-600 text-white',
    success: 'bg-green-600 text-white',
    warning: 'bg-amber-500 text-white',
    danger: 'bg-red-600 text-white',
  };

  return (
    <span
      className={cn(
        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
        variants[variant],
        className
      )}
    >
      {children}
    </span>
  );
}