import React, { Component, ErrorInfo, ReactNode } from 'react';
import { SystemErrorScreen } from './SystemErrorScreen';

interface Props {
  children: ReactNode;
  onGoHome?: () => void;
}

interface State {
  hasError: boolean;
  error: Error | null;
}

export class ErrorBoundary extends Component<Props, State> {
  public state: State = {
    hasError: false,
    error: null,
  };

  public static getDerivedStateFromError(error: Error): State {
    return { hasError: true, error };
  }

  public componentDidCatch(error: Error, errorInfo: ErrorInfo) {
    if (__DEV__) {
      console.error('ErrorBoundary capturó un error:', error, errorInfo);
    }
  }

  private handleReset = () => {
    this.setState({ hasError: false, error: null });
  };

  public render() {
    if (this.state.hasError) {
      return (
        <SystemErrorScreen
          kind="unknown"
          title="Error en la interfaz"
          message="Un componente dejó de responder. Puedes intentar recargar la vista."
          technicalDetail={this.state.error?.message}
          onRetry={this.handleReset}
          onGoHome={this.props.onGoHome}
        />
      );
    }

    return this.props.children;
  }
}