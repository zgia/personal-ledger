import { cva, type VariantProps } from 'class-variance-authority';

export const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl text-sm font-medium transition-all outline-none focus-visible:ring-2 focus-visible:ring-[#718B75]/30 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                'default':
                    'bg-sage-strong text-white hover:bg-[#58715C] dark:bg-[#718B75] dark:hover:bg-[#647D68] active:scale-[0.985] shadow-[0_1px_2px_rgba(48,53,47,0.08)]',
                'secondary':
                    'bg-[#F4F2EC] text-[#30352F] hover:bg-[#ECEAE3] dark:bg-[#30352F] dark:text-[#F2F1EB] dark:hover:bg-[#3A403A]',
                'outline':
                    'border border-[#EAE8E1] bg-[#FFFFFF] text-[#30352F] hover:bg-[#F7F6F2] dark:border-[#3C423C] dark:bg-[#272B27] dark:text-[#F2F1EB] dark:hover:bg-[#30352F]',
                'ghost':
                    'text-muted hover:bg-[#F0EEE8] hover:text-[#30352F] dark:text-[#B4B6AE] dark:hover:bg-[#30352F] dark:hover:text-[#F2F1EB]',
                'danger': 'bg-[#CB7770] text-white hover:bg-[#BD6862] dark:bg-[#B8635C]',
                'danger-ghost': 'text-[#CB7770] hover:bg-[#FBECEA] dark:hover:bg-[#4A3230]',
            },
            size: {
                'default': 'h-10 px-4 py-2',
                'sm': 'h-8 rounded-lg px-3 text-xs',
                'lg': 'h-11 rounded-xl px-5',
                'icon': 'size-9 rounded-lg',
                'icon-sm': 'size-8 rounded-lg',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export type ButtonVariants = VariantProps<typeof buttonVariants>;
