import { cn } from './utils';

export function Card({ children, className = '', padding = 'p-6', ...props }) {
  return (
    <div
      className={cn(
        'bg-gray-800 border border-gray-700 rounded-xl shadow-sm',
        padding,
        className
      )}
      {...props}
    >
      {children}
    </div>
  );
}