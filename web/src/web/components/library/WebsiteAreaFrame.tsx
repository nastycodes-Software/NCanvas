import type { ReactNode } from 'react';
import { PageHeader } from '@/components/PageHeader';
import { PageContainer } from '@/components/layout/PageContainer';

interface FrameProps {
  title: string;
  description?: ReactNode;
  actions?: ReactNode;
  children: ReactNode;
}

/** A website area of its own (Forms): its header and content. */
export function WebsiteAreaFrame({ title, description, actions, children }: FrameProps) {
  return (
    <PageContainer>
      <PageHeader title={title} description={description} actions={actions} />
      {children}
    </PageContainer>
  );
}
