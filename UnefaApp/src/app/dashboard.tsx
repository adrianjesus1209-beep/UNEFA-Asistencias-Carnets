// src/app/dashboard.tsx
import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  View,
  Text,
  Pressable,
  ScrollView,
  ActivityIndicator,
  RefreshControl,
} from 'react-native';
import { useRouter, useLocalSearchParams } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ArrowLeft } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { useAuth } from '@/context/AuthContext';
import { getToken } from '@/services/tokenStorage';
import { Header } from '@/components/Header';
import { StudentBottomNav } from '@/components/StudentBottomNav';
import { TeacherBottomNav, TeacherTab } from '@/components/TeacherBottomNav';
import { CoordinatorBottomNav } from '@/components/CoordinatorBottomNav';
import { DirectorBottomNav, DirectorTab } from '@/components/DirectorBottomNav';
import { EntityRole, buildRealRoleConfig } from '@/components/dashboard/types';
import { SessionBanner } from '@/components/dashboard/SessionBanner';
import { EstudianteDashboard } from '@/components/dashboard/EstudianteDashboard';
import { ProfesorDashboard } from '@/components/dashboard/ProfesorDashboard';
import { CoordinadorDashboard } from '@/components/dashboard/CoordinadorDashboard';
import { DirectorDashboard } from '@/components/dashboard/DirectorDashboard';
import { DirectorCoordinadoresView } from '@/components/dashboard/DirectorCoordinadoresView';
import { DirectorAuditoriaView } from '@/components/dashboard/DirectorAuditoriaView';
import { CarnetFotoView } from '@/components/dashboard/CarnetFotoView';
import { PerfilView } from '@/components/dashboard/PerfilView';
import * as EstudianteAsistenciaModule from '@/components/dashboard/EstudianteAsistenciaView';
import { DetalleAsistenciaView } from '@/components/dashboard/DetalleAsistenciaView';

const ResolvedEstudianteAsistenciaView: React.ComponentType<any> =
  (EstudianteAsistenciaModule as any).EstudianteAsistenciaView ??
  (EstudianteAsistenciaModule as any).default ??
  (Object.values(EstudianteAsistenciaModule).find((val) => typeof val === 'function') as React.ComponentType<any>) ??
  (() => null);

export type { EntityRole };

const API_BASE_URL = (process.env.EXPO_PUBLIC_API_URL ?? '').replace(/\/+$/, '');

function mapBackendRoleToEntityRole(rawRole?: string | null): EntityRole | null {
  if (!rawRole) return null;
  const normalized = rawRole.trim().toLowerCase();

  if (normalized === 'student' || normalized === 'estudiante') return 'estudiante';
  if (normalized === 'teacher' || normalized === 'profesor' || normalized === 'docente') {
    return 'profesor';
  }
  if (
    normalized === 'academic coordinator' ||
    normalized === 'coordinator' ||
    normalized === 'coordinador'
  ) {
    return 'coordinador';
  }
  if (normalized === 'director' || normalized === 'super administrator') return 'director';

  return null;
}

export default function DashboardScreen() {
  const router = useRouter();
  const params = useLocalSearchParams<{ role?: string }>();
  const { user, isLoading, logout, refreshUser } = useAuth();

  const [activeTab, setActiveTab] = useState<string>('inicio');
  const [isLoggingOut, setIsLoggingOut] = useState<boolean>(false);
  const [authToken, setAuthToken] = useState<string | null>(null);
  const [isRefreshing, setIsRefreshing] = useState<boolean>(false);
  const [detailRefreshCount, setDetailRefreshCount] = useState<number>(0);
  const [selectedSection, setSelectedSection] = useState<{ id: number; name: string } | null>(
    null,
  );

  useEffect(() => {
    if (!isLoading && !user) {
      router.replace('/login' as any);
    }
  }, [isLoading, user, router]);

  useEffect(() => {
    let mounted = true;
    if (user) {
      getToken()
        .then((t) => {
          if (mounted) setAuthToken(t);
        })
        .catch(() => {
          if (mounted) setAuthToken(null);
        });
    } else {
      setAuthToken(null);
    }
    return () => {
      mounted = false;
    };
  }, [user]);

  useEffect(() => {
    if (activeTab !== 'asistencia') {
      setSelectedSection(null);
    }
  }, [activeTab]);

  const backendActiveRoleName = useMemo(() => {
    if (!user || !Array.isArray(user.roles)) return null;
    const active = user.roles.find((r) => r.pivot?.is_active === 1) ?? user.roles[0];
    return active?.role_name ?? null;
  }, [user]);

  const userRole = mapBackendRoleToEntityRole(backendActiveRoleName);
  const paramRole = mapBackendRoleToEntityRole(params.role ?? null);

  const activeRole: EntityRole = userRole ?? paramRole ?? 'estudiante';
  const currentRole = useMemo(
    () => buildRealRoleConfig(activeRole, user),
    [activeRole, user],
  );

  useEffect(() => {
    setActiveTab('inicio');
    setSelectedSection(null);
  }, [activeRole]);

  const handlePullToRefresh = useCallback(async () => {
    if (!user || isLoggingOut || isRefreshing) return;
    setIsRefreshing(true);
    try {
      await refreshUser();
      if (selectedSection) {
        setDetailRefreshCount((prev) => prev + 1);
      }
    } finally {
      setIsRefreshing(false);
    }
  }, [user, isLoggingOut, isRefreshing, refreshUser, selectedSection]);

  const handleLogout = async () => {
    if (isLoggingOut) return;
    setIsLoggingOut(true);
    try {
      await logout();
    } finally {
      setIsLoggingOut(false);
    }
  };

  const currentPhotoUri =
    (user as any)?.photo_url ??
    user?.profile?.profile_picture ??
    (user as any)?.foto ??
    null;

  const enrollments = Array.isArray((user as any)?.enrollments) ? (user as any).enrollments : [];

  const getHeaderSubtitle = () => {
    if (selectedSection) return 'Historial de Asistencia';
    if (activeTab === 'carnet') return `Mi Carnet · ${currentRole.title}`;
    if (activeTab === 'perfil') return `Mi Perfil · ${currentRole.title}`;
    if (activeTab === 'asistencia') return `Asistencias · ${currentRole.title}`;
    if (activeTab === 'clase') return `Clase Activa · ${currentRole.title}`;
    if (activeRole === 'director' && activeTab === 'registrar') {
      return `Registrar · ${currentRole.title}`;
    }
    if (activeRole === 'director' && activeTab === 'auditoria') {
      return `Auditoría · ${currentRole.title}`;
    }
    return `Panel ${currentRole.title}`;
  };

  const renderContent = () => {
    if (selectedSection && activeTab === 'asistencia') {
      return (
        <DetalleAsistenciaView
          sectionId={selectedSection.id}
          subjectName={selectedSection.name}
          onBack={() => setSelectedSection(null)}
          refreshTrigger={detailRefreshCount}
        />
      );
    }

    if (activeTab === 'carnet') {
      return (
        <CarnetFotoView
          config={currentRole}
          initialPhotoUri={currentPhotoUri}
          uploadUrl={`${API_BASE_URL}/api/v1/student/carnet-photo`}
          token={authToken}
          onPhotoSaved={async () => {
            await refreshUser();
          }}
        />
      );
    }

    if (activeTab === 'perfil') {
      return (
        <PerfilView
          config={currentRole}
          onLogout={handleLogout}
        />
      );
    }

    if (activeRole === 'estudiante' && activeTab === 'asistencia') {
      return (
        <ResolvedEstudianteAsistenciaView
          config={currentRole}
          enrollments={enrollments}
          onPressSubject={(sectionId: number, subjectName: string) =>
            setSelectedSection({ id: sectionId, name: subjectName })
          }
        />
      );
    }

    if (activeRole === 'director' && activeTab === 'registrar') {
      return <DirectorCoordinadoresView />;
    }

    if (activeRole === 'director' && activeTab === 'auditoria') {
      return <DirectorAuditoriaView />;
    }

    return (
      <>
        <SessionBanner
          activeRole={activeRole}
          config={currentRole}
          onLogout={handleLogout}
        />

        {activeRole === 'estudiante' && (
          <EstudianteDashboard
            user={user}
            onPressSubject={(sectionId, subjectName) => {
              setActiveTab('asistencia');
              setSelectedSection({ id: sectionId, name: subjectName });
            }}
          />
        )}
        {activeRole === 'profesor' && <ProfesorDashboard />}
        {activeRole === 'coordinador' && <CoordinadorDashboard />}
        {activeRole === 'director' && <DirectorDashboard />}
      </>
    );
  };

  if (isLoading || !user) {
    return (
      <SafeAreaView
        edges={['top', 'left', 'right']}
        className="flex-1 bg-white items-center justify-center">
        <ActivityIndicator size="large" color={UnefaColors.navy} />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={['top', 'left', 'right']} className="flex-1 bg-white">
      <Header subtitle={getHeaderSubtitle()} showBack={true} />

      <ScrollView
        className="flex-1"
        contentContainerStyle={{ paddingBottom: 40, alignItems: 'center' }}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={isRefreshing}
            onRefresh={handlePullToRefresh}
            colors={[UnefaColors.blue]}
            tintColor={UnefaColors.blue}
          />
        }>
        <View className="w-full px-4 pt-4" style={{ maxWidth: 480 }}>
          {renderContent()}

          {!selectedSection && (
            <View className="mt-2.5 mb-5 items-center">
              <Pressable
                disabled={isLoggingOut}
                className="flex-row items-center gap-2 py-3 px-5 rounded-xl bg-slate-100 border border-slate-300"
                onPress={handleLogout}>
                <ArrowLeft size={16} color={UnefaColors.navy} />
                <Text className="text-[13px] font-black" style={{ color: UnefaColors.navy }}>
                  {isLoggingOut ? 'Cerrando sesión...' : 'Cerrar sesión'}
                </Text>
              </Pressable>
            </View>
          )}
        </View>
      </ScrollView>

      {!selectedSection && (
        <>
          {activeRole === 'estudiante' && (
            <StudentBottomNav
              activeTab={activeTab as any}
              onPressInicio={() => setActiveTab('inicio')}
              onPressCarnet={() => setActiveTab('carnet')}
              onPressAsistencia={() => setActiveTab('asistencia')}
              onPressPerfil={() => setActiveTab('perfil')}
            />
          )}
          {activeRole === 'profesor' && (
            <TeacherBottomNav
              activeTab={activeTab as TeacherTab}
              onPressInicio={() => setActiveTab('inicio')}
              onPressActas={() => router.push('/actas')}
              onPressPerfil={() => setActiveTab('perfil')}
            />
          )}
          {activeRole === 'coordinador' && (
            <CoordinatorBottomNav
              activeTab={activeTab as any}
              onPressInicio={() => setActiveTab('inicio')}
              onPressCatedras={() => setActiveTab('catedras')}
              onPressGestion={() => setActiveTab('gestion')}
              onPressPerfil={() => setActiveTab('perfil')}
            />
          )}
          {activeRole === 'director' && (
            <DirectorBottomNav
              activeTab={activeTab as DirectorTab}
              onPressInicio={() => setActiveTab('inicio')}
              onPressRegistrar={() => setActiveTab('registrar')}
              onPressAuditoria={() => setActiveTab('auditoria')}
              onPressPerfil={() => setActiveTab('perfil')}
            />
          )}
        </>
      )}
    </SafeAreaView>
  );
}