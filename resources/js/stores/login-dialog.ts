import { create } from 'zustand';

type LoginDialogState = {
    open: boolean;
    setOpen: (open: boolean) => void;
};

/**
 * Whether the login dialog (LoginDialog, mounted once in AppLayout) is open.
 * Anything can open it, so a guest logs in without leaving the page.
 */
export const useLoginDialog = create<LoginDialogState>()((set) => ({
    open: false,
    setOpen: (open) => set({ open }),
}));

export const openLoginDialog = (): void =>
    useLoginDialog.getState().setOpen(true);
