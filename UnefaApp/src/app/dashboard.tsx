import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  View,
  ScrollView,
  RefreshControl,
} from 'react-native';
import { useRouter, useLocalSearchParams, useFocusEffect } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { UnefaColors } from '@/constants/theme';
import { useAuth } from '@/context/AuthContext';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { Header } from '@/components/Header';
import { StudentBottomNav } from '@/components/StudentBottomNav';
import { TeacherBottomNav, TeacherTab } from '@/components/TeacherBottomNav';
import { CoordinatorBottomNav, CoordinatorTab } from '@/components/CoordinatorBottomNav';
import { DirectorBottomNav, DirectorTab } from '@/components/DirectorBottomNav';
import { EntityRole, buildRealRoleConfig } from '@/components/dashboard/types';
import { SessionBanner } from '@/components/dashboard/SessionBanner';
import { RoleSelectorModal } from '@/components/dashboard/RoleSelectorModal';
import { EstudianteDashboard } from '@/components/dashboard/EstudianteDashboard';
import { EstudianteInscripcionView } from '@/components/dashboard/EstudianteInscripcionView';
import {
  SecurityQuestionsModal,
  SavedSecurityAnswer,
} from '@/components/dashboard/SecurityQuestionsModal';
import { ProfesorDashboard } from '@/components/dashboard/ProfesorDashboard';
import { CoordinadorDashboard } from '@/components/dashboard/CoordinadorDashboard';
import { CoordinadorGestionView } from '@/components/dashboard/CoordinadorGestionView';
import { DirectorDashboard } from '@/components/dashboard/DirectorDashboard';
import { DirectorCoordinadoresView } from '@/components/dashboard/DirectorCoordinadoresView';
import { DirectorAuditoriaView } from '@/components/dashboard/DirectorAuditoriaView';
import { CarnetFotoView } from '@/components/dashboard/CarnetFotoView';
import { PerfilView } from '@/components/dashboard/PerfilView';
import { EstudianteAsistenciaView } from '@/components/dashboard/EstudianteAsistenciaView';
import { DetalleAsistenciaView } from '@/components/dashboard/DetalleAsistenciaView';
import { DashboardScreenSkeleton } from '@/components/dashboard/SystemSkeletons';
export type { EntityRole };

const BASE_API_URL = API_URL.replace(/\/+$/, '');
const FOCUS_REFRESH_COOLDOWN_MS = 5000;

const ROLE_CARNET_LABEL: Record<EntityRole, string> = {
  estudiante: 'ESTUDIANTE',
  profesor: 'PROFESOR',
  coordinador: 'COORDINADOR',
  director: 'DIRECTOR',
};

function mapBackendRoleToEntityRole(rawRole?: string | null): EntityRole | null {
  if (!rawRole) return null;
  const normalized = rawRole.trim().toLowerCase();

  if (normalized === 'student' || normalized === 'estudiante') return 'estudiante';
  if (
    normalized === 'teacher' ||
    normalized === 'profesor' ||
    normalized === 'profesora' ||
    normalized === 'docente' ||
    normalized === 'professor'
  ) {
    return 'profesor';
  }
  if (
    normalized === 'academic coordinator' ||
    normalized === 'coordinator' ||
    normalized === 'coordinador'
  ) {
    return 'coordinador';
  }
  if (
    normalized === 'director' ||
    normalized === 'super administrator' ||
    normalized === 'super admin'
  ) {
    return 'director';
  }

  return null;
}

export default function DashboardScreen() {
  const router = useRouter();
  const params = useLocalSearchParams<{ role?: string; tab?: string; reset?: string }>();
  const {
    user,
    isLoading,
    isSyncingSession,
    isBiometricLocked,
    sessionVersion,
    lastSyncedAt,
    userRoles,
    activeRole: authActiveRole,
    setActiveRole,
    logout,
    refreshUser,
  } = useAuth();

  const [activeTab, setActiveTab] = useState<string>('inicio');
  const [isLoggingOut, setIsLoggingOut] = useState<boolean>(false);
  const [authToken, setAuthToken] = useState<string | null>(null);
  const [isRefreshing, setIsRefreshing] = useState<boolean>(false);
  const [refreshCounter, setRefreshCounter] = useState<number>(0);
  const [detailRefreshCount, setDetailRefreshCount] = useState<number>(0);
  const [selectedSection, setSelectedSection] = useState<{ id: number; name: string } | null>(
    null,
  );
  const [showSecurityModal, setShowSecurityModal] = useState<boolean>(false);
  const [showRoleSelector, setShowRoleSelector] = useState<boolean>(false);
  const [securityAnswers, setSecurityAnswers] = useState<SavedSecurityAnswer[]>([]);

  const lastHandledResetRef = useRef<string | undefined>(undefined);
  const checkedUserIdRef = useRef<string | number | null>(null);
  const didMountFocusRef = useRef<boolean>(false);
  const lastFocusRefreshRef = useRef<number>(0);
  const lastSessionVersionRef = useRef<number>(0);

  const goToDashboardStart = useCallback(() => {
    setSelectedSection(null);
    setActiveTab('inicio');
    router.setParams({ tab: 'inicio' } as any);
  }, [router]);

  useEffect(() => {
    if (!isLoading && !user) {
      router.replace('/login' as any);
    }
  }, [isLoading, user, router]);

  // Fix 3: solo incrementar refreshCounter si sessionVersion cambió realmente
  useEffect(() => {
    if (sessionVersion > 0 && sessionVersion !== lastSessionVersionRef.current) {
      lastSessionVersionRef.current = sessionVersion;
      setRefreshCounter((prev) => prev + 1);
      if (selectedSection) {
        setDetailRefreshCount((prev) => prev + 1);
      }
    }
  }, [sessionVersion, selectedSection]);

  // Fix 1: useFocusEffect con cooldown + sin user/refreshUser en deps
  useFocusEffect(
    useCallback(() => {
      if (!didMountFocusRef.current) {
        didMountFocusRef.current = true;
        return;
      }
      if (!user || isBiometricLocked || isLoggingOut) return;

      const now = Date.now();
      if (now - lastFocusRefreshRef.current < FOCUS_REFRESH_COOLDOWN_MS) {
        return;
      }
      lastFocusRefreshRef.current = now;

      refreshUser({ force: true })
        .then(() => {
          setRefreshCounter((prev) => prev + 1);
          if (selectedSection) {
            setDetailRefreshCount((prev) => prev + 1);
          }
        })
        .catch(() => {});
      // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isBiometricLocked, isLoggingOut, selectedSection]),
  );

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
    if (!user?.id) return;
    if (checkedUserIdRef.current === user.id) return;

    let cancelled = false;

    const checkSecurityQuestionsStatus = async () => {
      try {
        const token = authToken ?? (await getToken());
        if (!token || !BASE_API_URL || cancelled) return;

        const res = await fetch(`${BASE_API_URL}/api/v1/security-questions`, {
          method: 'GET',
          headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
          },
        });

        if (!res.ok || cancelled) return;

        const data: { has_security_questions?: boolean; saved_count?: number } | null =
          await res.json().catch(() => null);

        if (cancelled || !data) return;

        checkedUserIdRef.current = user.id;

        const alreadyConfigured =
          data.has_security_questions === true ||
          (typeof data.saved_count === 'number' && data.saved_count >= 2);

        setShowSecurityModal(!alreadyConfigured);
      } catch {
        // Si falla la consulta de red, no bloqueamos el panel del usuario
      }
    };

    checkSecurityQuestionsStatus();

    return () => {
      cancelled = true;
    };
  }, [user?.id, authToken]);

  useEffect(() => {
    const resetToken = params.reset ? String(params.reset) : undefined;
    if (resetToken && resetToken !== lastHandledResetRef.current) {
      lastHandledResetRef.current = resetToken;
      setSelectedSection(null);
      setActiveTab('inicio');
      return;
    }

    if (params.tab) {
      const nextTab = String(params.tab);
      setActiveTab(nextTab);
      if (nextTab !== 'asistencia') {
        setSelectedSection(null);
      }
    }
  }, [params.tab, params.reset]);

  useEffect(() => {
    if (activeTab !== 'asistencia') {
      setSelectedSection(null);
    }
  }, [activeTab]);

  const paramRole = mapBackendRoleToEntityRole(params.role ?? null);

  const activeRole: EntityRole =
    mapBackendRoleToEntityRole(authActiveRole ?? null) ??
    paramRole ??
    'estudiante';

  const currentRole = useMemo(
    () => buildRealRoleConfig(activeRole, user),
    [activeRole, user],
  );

  useEffect(() => {
    if (userRoles.length > 1 && !authActiveRole) {
      setShowRoleSelector(true);
    }
  }, [userRoles, authActiveRole]);

  useEffect(() => {
    setActiveTab('inicio');
    setSelectedSection(null);
  }, [activeRole]);

  const handleChangeRole = useCallback(
    async (role: string) => {
      try {
        await setActiveRole(role);
      } catch {
        // Si falla, igual cerramos el modal para no dejar al usuario atrapado
      }
      setShowRoleSelector(false);
      setActiveTab('inicio');
      setSelectedSection(null);
      router.setParams({ role, tab: 'inicio' } as any);
    },
    [setActiveRole, router],
  );

  const handleOpenRoleSelector = useCallback(() => {
    if (userRoles.length > 1) {
      setShowRoleSelector(true);
    }
  }, [userRoles.length]);

  const handlePullToRefresh = useCallback(async () => {
    if (!user || isLoggingOut || isRefreshing) return;
    setIsRefreshing(true);
    try {
      await refreshUser({ force: true });
      setRefreshCounter((prev) => prev + 1);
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
      checkedUserIdRef.current = null;
      setShowSecurityModal(false);
      setShowRoleSelector(false);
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

  // Fix 2: enrollments estable con useMemo
  const enrollments = useMemo(
    () => (Array.isArray((user as any)?.enrollments) ? (user as any).enrollments : []),
    [user],
  );

  const getHeaderSubtitle = () => {
    if (selectedSection) return 'Historial de Asistencia';
    if (activeTab === 'carnet') return `Mi Carnet · ${currentRole.title}`;
    if (activeTab === 'perfil') return `Mi Perfil · ${currentRole.title}`;
    if (activeTab === 'gestion') return `Gestion Academica · ${currentRole.title}`;
    if (activeTab === 'catedras') return `Reportes · ${currentRole.title}`;
    if (activeTab === 'asistencia') return `Asistencias · ${currentRole.title}`;
    if (activeTab === 'clase') return `Clase Activa · ${currentRole.title}`;
    if (activeRole === 'director' && activeTab === 'registrar') {
      return `Registrar · ${currentRole.title}`;
    }
    if (activeRole === 'director' && activeTab === 'auditoria') {
      return `Auditoria · ${currentRole.title}`;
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
      const roleUploadUrl =
        activeRole === 'director'
          ? `${BASE_API_URL}/api/v1/director/carnet-photo`
          : activeRole === 'coordinador'
            ? `${BASE_API_URL}/api/v1/coordinator/profile-photo`
            : activeRole === 'profesor'
              ? `${BASE_API_URL}/api/v1/teacher/profile-photo`
              : `${BASE_API_URL}/api/v1/student/carnet-photo`;

      const activeRoleEntry =
        user?.roles?.find((r) => r.pivot?.is_active === 1) ?? user?.roles?.[0];

      return (
        <CarnetFotoView
          config={currentRole}
          carnetInfo={{
            roleName: ROLE_CARNET_LABEL[activeRole],
            displayName: [user?.profile?.first_name, user?.profile?.last_name]
              .filter(Boolean)
              .join(' '),
            idNumber: user?.profile?.id_number,
            photoUri: currentPhotoUri,
            credentialNumber: activeRoleEntry?.pivot?.credential_number,
            primaryRole: userRoles[0] ?? null,
            allRoles: userRoles,
          }}
          initialPhotoUri={currentPhotoUri}
          uploadUrl={roleUploadUrl}
          token={authToken}
          onPhotoSaved={async () => {
            await refreshUser({ force: true });
            setRefreshCounter((prev) => prev + 1);
          }}
        />
      );
    }

    if (activeTab === 'perfil') {
      return <PerfilView config={currentRole} onLogout={handleLogout} />;
    }

    if (activeRole === 'estudiante' && activeTab === 'asistencia') {
      return (
        <EstudianteAsistenciaView
          config={currentRole}
          enrollments={enrollments}
          onPressSubject={(sectionId: number, subjectName: string) =>
            setSelectedSection({ id: sectionId, name: subjectName })
          }
        />
      );
    }

    if (activeRole === 'coordinador' && activeTab === 'gestion') {
      return (
        <CoordinadorGestionView
          token={authToken}
          onActionSuccess={async () => {
            await refreshUser({ force: true });
            setRefreshCounter((prev) => prev + 1);
          }}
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
          userRoles={userRoles}
          onChangeRole={handleOpenRoleSelector}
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
        {activeRole === 'coordinador' && (
          <CoordinadorDashboard
            token={authToken}
            refreshTrigger={refreshCounter}
            onPeriodChanged={async () => {
              await refreshUser({ force: true });
              setRefreshCounter((prev) => prev + 1);
            }}
          />
        )}
        {activeRole === 'director' && <DirectorDashboard refreshTrigger={refreshCounter} />}
      </>
    );
  };

  if (isLoading || !user) {
    return (
      <SafeAreaView
        edges={['top', 'left', 'right']}
        className="flex-1 bg-white items-center justify-center">
        <DashboardScreenSkeleton />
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
        </View>
      </ScrollView>

      {activeRole === 'estudiante' && activeTab === 'inicio' && !selectedSection && (
        <EstudianteInscripcionView
          token={authToken}
          userId={user?.id}
          refreshTrigger={refreshCounter}
          onEnrolled={async () => {
            // Fix 5: NO incrementar refreshCounter aquí
            // (ya lo hace el efecto de sessionVersion al refrescar el user)
            await refreshUser({ force: true });
          }}
        />
      )}

      <SecurityQuestionsModal
        visible={showSecurityModal}
        token={authToken}
        onCompleted={(saved) => {
          setSecurityAnswers(saved);
          setShowSecurityModal(false);
        }}
        onDismiss={() => setShowSecurityModal(false)}
      />

      <RoleSelectorModal
        visible={showRoleSelector}
        roles={userRoles}
        activeRole={authActiveRole}
        onSelect={handleChangeRole}
        onClose={() => setShowRoleSelector(false)}
      />

      {!selectedSection && (
        <>
          {activeRole === 'estudiante' && (
            <StudentBottomNav
              activeTab={activeTab as any}
              isSyncing={isSyncingSession || isRefreshing}
              lastSyncedAt={lastSyncedAt}
              onPressInicio={goToDashboardStart}
              onPressCarnet={() => {
                setSelectedSection(null);
                setActiveTab('carnet');
              }}
              onPressAsistencia={() => {
                setSelectedSection(null);
                setActiveTab('asistencia');
              }}
              onPressPerfil={() => {
                setSelectedSection(null);
                setActiveTab('perfil');
              }}
            />
          )}
          {activeRole === 'profesor' && (
            <TeacherBottomNav
              activeTab={activeTab as TeacherTab}
              isSyncing={isSyncingSession || isRefreshing}
              lastSyncedAt={lastSyncedAt}
              onPressClase={goToDashboardStart}
              onPressCarnet={() => {
                setSelectedSection(null);
                setActiveTab('carnet');
              }}
              onPressActas={() => router.push('/actas')}
              onPressPerfil={() => {
                setSelectedSection(null);
                setActiveTab('perfil');
              }}
            />
          )}
          {activeRole === 'coordinador' && (
            <CoordinatorBottomNav
              activeTab={activeTab as CoordinatorTab}
              onPressInicio={goToDashboardStart}
              onPressReportes={goToDashboardStart}
              onPressCatedras={goToDashboardStart}
              onPressGestion={() => {
                setSelectedSection(null);
                setActiveTab('gestion');
              }}
              onPressCarnet={() => {
                setSelectedSection(null);
                setActiveTab('carnet');
              }}
              onPressPerfil={() => {
                setSelectedSection(null);
                setActiveTab('perfil');
              }}
            />
          )}
          {activeRole === 'director' && (
            <DirectorBottomNav
              activeTab={activeTab as DirectorTab}
              onPressInicio={goToDashboardStart}
              onPressRegistrar={() => {
                setSelectedSection(null);
                setActiveTab('registrar');
              }}
              onPressCarnet={() => {
                setSelectedSection(null);
                setActiveTab('carnet');
              }}
              onPressAuditoria={() => {
                setSelectedSection(null);
                setActiveTab('auditoria');
              }}
              onPressPerfil={() => {
                setSelectedSection(null);
                setActiveTab('perfil');
              }}
            />
          )}
        </>
      )}
    </SafeAreaView>
  );
}