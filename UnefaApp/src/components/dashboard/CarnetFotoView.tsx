import React, { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  Pressable,
  Image,
  ActivityIndicator,
  Modal,
  ScrollView,
} from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import {
  Camera,
  Download,
  Eye,
  FileText,
  X,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { useAuth } from '@/context/AuthContext';
import { useAlert } from '@/context/AlertContext';
import { ToastBanner, type ToastTone } from './ToastBanner';
import { MotiSkeleton } from './MotiSkeleton';

export interface RoleCarnetInfo {
  roleName?: string;
  displayName?: string;
  idNumber?: string;
  photoUri?: string | null;
  credentialNumber?: string;
  qrToken?: string;
  expirationDate?: string;
  expirationMonthYear?: string;
  primaryRole?: string | null;
  allRoles?: string[];
}

interface CarnetFotoViewProps {
  config: RoleConfig;
  carnetInfo?: RoleCarnetInfo;
  initialPhotoUri?: string | null;
  uploadUrl?: string;
  onPhotoSaved?: (photoUrl: string) => Promise<void> | void;
  downloadUrl?: string;
  token?: string | null;
}

type AuthRoleEntry = {
  role_name?: string;
  pivot?: {
    is_active?: number;
  };
};

type AuthUserLike = {
  role?: string;
  roles?: AuthRoleEntry[];
} | null;

function getNormalizedApiBase(): string {
  return API_URL.replace(/\/+$/, '');
}

function resolveRoleSlug(
  config: RoleConfig,
  carnetInfo?: RoleCarnetInfo,
  authUser?: AuthUserLike,
): string {
  const configAny = config as unknown as Record<string, unknown>;
  const roleField =
    typeof configAny.role === 'string'
      ? configAny.role
      : typeof configAny.role_name === 'string'
        ? configAny.role_name
        : '';

  const activeUserRole =
    authUser?.roles?.find((r) => Number(r.pivot?.is_active) === 1)?.role_name ??
    authUser?.roles?.[0]?.role_name ??
    authUser?.role ??
    '';

  const explicitRole = (carnetInfo?.roleName || roleField || activeUserRole || '')
    .trim()
    .toLowerCase();
  const combined = `${explicitRole} ${(config.title || '').toLowerCase()}`;

  if (explicitRole.includes('super admin') || combined.includes('super admin')) {
    return 'super-administrador';
  }
  if (explicitRole.includes('director') || combined.includes('director')) {
    return 'director';
  }
  if (
    explicitRole.includes('coordinad') ||
    explicitRole.includes('coordinator') ||
    combined.includes('coordinador') ||
    combined.includes('coordinator')
  ) {
    return 'coordinador';
  }
  if (
    explicitRole.includes('profesor') ||
    explicitRole.includes('docente') ||
    explicitRole.includes('teacher') ||
    combined.includes('profesor') ||
    combined.includes('docente') ||
    combined.includes('teacher')
  ) {
    return 'profesor';
  }
  return 'estudiante';
}

function resolveFullUploadUrl(roleSlug: string, explicitUploadUrl?: string): string {
  const base = getNormalizedApiBase();
  if (explicitUploadUrl && explicitUploadUrl.trim()) {
    const raw = explicitUploadUrl.trim();
    if (/^https?:\/\//i.test(raw)) {
      return raw;
    }
    return `${base}${raw.startsWith('/') ? raw : `/${raw}`}`;
  }

  if (roleSlug === 'director' || roleSlug === 'super-administrador') {
    return `${base}/api/v1/director/carnet-photo`;
  }
  if (roleSlug === 'coordinador') {
    return `${base}/api/v1/coordinator/profile-photo`;
  }
  if (roleSlug === 'profesor' || roleSlug === 'docente') {
    return `${base}/api/v1/teacher/profile-photo`;
  }
  return `${base}/api/v1/student/carnet-photo`;
}

function getDocumentDirectoryUri(): string {
  const fsAny = FileSystem as unknown as {
    Paths?: { document?: { uri?: string }; cache?: { uri?: string } };
    documentDirectory?: string | null;
    cacheDirectory?: string | null;
  };

  const rawDir =
    fsAny.documentDirectory ??
    fsAny.Paths?.document?.uri ??
    fsAny.cacheDirectory ??
    fsAny.Paths?.cache?.uri ??
    '';

  if (!rawDir) return '';
  return rawDir.endsWith('/') ? rawDir : `${rawDir}/`;
}

export function CarnetFotoView({
  config,
  carnetInfo,
  uploadUrl,
  onPhotoSaved,
  downloadUrl,
  token: propToken,
}: CarnetFotoViewProps) {
  const { user } = useAuth();
  const { showError, showSuccess } = useAlert();
  const [isUploading, setIsUploading] = useState(false);
  const [isLoadingPages, setIsLoadingPages] = useState(false);
  const [isSavingPdf, setIsSavingPdf] = useState(false);
  const [previewVisible, setPreviewVisible] = useState(false);
  const [preparedPdfUri, setPreparedPdfUri] = useState<string | null>(null);
  const [frontPageUri, setFrontPageUri] = useState<string | null>(null);
  const [backPageUri, setBackPageUri] = useState<string | null>(null);
  const [pagesError, setPagesError] = useState<string | null>(null);

  const [modalToast, setModalToast] = useState<{
    visible: boolean;
    tone: ToastTone;
    title: string;
    message: string;
  }>({ visible: false, tone: 'error', title: '', message: '' });

  const notify = (tone: ToastTone, title: string, message: string) => {
    if (previewVisible) {
      setModalToast({ visible: true, tone, title, message });
    }
    if (tone === 'success') {
      showSuccess(title, message);
    } else {
      showError(title, message);
    }
  };

  const navyColor = (UnefaColors as any)?.navy ?? '#0A2463';
  const goldColor = (UnefaColors as any)?.gold ?? '#F59E0B';
  const roleSlug = resolveRoleSlug(config, carnetInfo, user);
  const pdfFileName = `carnet-unefa-${roleSlug}.pdf`;

  const fetchOfficialPages = useCallback(async () => {
    try {
      setIsLoadingPages(true);
      setPagesError(null);

      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        setPagesError('Sesión requerida para cargar el carnet oficial.');
        return;
      }

      const pagesUrl = `${getNormalizedApiBase()}/api/v1/carnet/pages?role=${encodeURIComponent(roleSlug)}`;
      const res = await fetch(pagesUrl, {
        headers: {
          Authorization: `Bearer ${activeToken}`,
          Accept: 'application/json',
          'X-Active-Role': roleSlug,
        },
      });

      const json = await res.json().catch(() => null);
      if (!res.ok || !json?.ok || !json?.front) {
        setPagesError(
          json?.message || `No se pudo renderizar el PDF oficial (${res.status}).`,
        );
        return;
      }

      setFrontPageUri(json.front);
      setBackPageUri(json.back ?? null);
    } catch (err: any) {
      setPagesError(err?.message || 'Error de conexión al cargar el carnet oficial.');
    } finally {
      setIsLoadingPages(false);
    }
  }, [propToken, roleSlug]);

  useEffect(() => {
    fetchOfficialPages();
  }, [fetchOfficialPages]);

  const handlePickAndUploadPhoto = async () => {
    if (isUploading) return;

    try {
      const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!permission.granted) {
        notify(
          'error',
          'Permiso denegado',
          'Activa el permiso de galería para seleccionar tu foto de perfil.',
        );
        return;
      }

      const pickerResult = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        aspect: [3, 4],
        quality: 0.8,
      });

      if (pickerResult.canceled || !pickerResult.assets?.length) {
        return;
      }

      const asset = pickerResult.assets[0];
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        notify('error', 'Sesión requerida', 'Inicia sesión nuevamente para subir tu foto.');
        return;
      }

      setIsUploading(true);

      const rawUri = asset.uri;
      const mimeType = asset.mimeType || 'image/jpeg';
      const extFromMime = mimeType.split('/')[1]?.replace('jpeg', 'jpg') || 'jpg';
      const fileName =
        asset.fileName || `carnet-${roleSlug}-${Date.now()}.${extFromMime}`;

      const endpoint = resolveFullUploadUrl(roleSlug, uploadUrl);
      const fieldName = roleSlug === 'coordinador' ? 'profile_photo' : 'photo';

      const uploadResult = await FileSystem.uploadAsync(endpoint, rawUri, {
        httpMethod: 'POST',
        uploadType: FileSystem.FileSystemUploadType.MULTIPART,
        fieldName,
        mimeType,
        parameters: {
          filename: fileName,
        },
        headers: {
          Authorization: `Bearer ${activeToken}`,
          Accept: 'application/json',
        },
      });

      let data: any = null;
      try {
        data = uploadResult.body ? JSON.parse(uploadResult.body) : null;
      } catch {
        data = { message: uploadResult.body };
      }

      if (uploadResult.status < 200 || uploadResult.status >= 300 || data?.ok === false) {
        const msg =
          data?.message ||
          data?.errors?.[fieldName]?.[0] ||
          data?.errors?.photo?.[0] ||
          data?.errors?.profile_photo?.[0] ||
          `Error ${uploadResult.status} al subir la foto de perfil.`;
        notify('error', 'Error al subir foto', msg);
        return;
      }

      setPreparedPdfUri(null);
      await fetchOfficialPages();

      const savedUri = data?.photo_url || data?.profile_picture || data?.foto || rawUri;
      if (onPhotoSaved) {
        await onPhotoSaved(savedUri);
      }

      notify(
        'success',
        'Foto actualizada',
        data?.message || 'Tu foto de perfil se guardó correctamente en el carnet.',
      );
    } catch (err: any) {
      notify(
        'error',
        'Error al subir foto',
        err?.message || 'No se pudo enviar la foto al servidor.',
      );
    } finally {
      setIsUploading(false);
    }
  };

  const handleOpenPreview = async () => {
    if (isLoadingPages) return;

    try {
      setIsLoadingPages(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        notify('error', 'Sesión requerida', 'Inicia sesión nuevamente para previsualizar tu carnet.');
        return;
      }

      const docDir = getDocumentDirectoryUri();
      if (!docDir) {
        notify('error', 'Error de almacenamiento', 'No se pudo acceder al directorio de archivos.');
        return;
      }

      const baseTargetUrl =
        downloadUrl || `${getNormalizedApiBase()}/api/v1/carnet/download`;
      const sep = baseTargetUrl.includes('?') ? '&' : '?';
      const targetUrl = `${baseTargetUrl}${sep}role=${encodeURIComponent(roleSlug)}`;

      const fileUri = `${docDir}${pdfFileName}`;

      const result = await FileSystem.downloadAsync(targetUrl, fileUri, {
        headers: {
          Authorization: `Bearer ${activeToken}`,
          Accept: 'application/pdf',
          'X-Active-Role': roleSlug,
        },
      });

      if (result.status !== 200) {
        notify('error', 'Error', `No se pudo generar el PDF del carnet (${result.status}).`);
        return;
      }

      setPreparedPdfUri(result.uri);
      await fetchOfficialPages();
      setPreviewVisible(true);
    } catch (err: any) {
      notify(
        'error',
        'Error de previsualización',
        err?.message || 'Ocurrió un problema al preparar el carnet.',
      );
    } finally {
      setIsLoadingPages(false);
    }
  };

  const handleConfirmDownloadPdf = async () => {
    if (!preparedPdfUri || isSavingPdf) return;

    try {
      setIsSavingPdf(true);
      if (await Sharing.isAvailableAsync()) {
        await Sharing.shareAsync(preparedPdfUri, {
          mimeType: 'application/pdf',
          dialogTitle: 'Descargar o guardar carnet PDF UNEFA',
        });
      } else {
        notify('success', 'PDF listo', `Archivo guardado en ${preparedPdfUri}`);
      }
    } catch (err: any) {
      notify(
        'error',
        'Error al descargar',
        err?.message || 'No se pudo abrir la opción para guardar el PDF.',
      );
    } finally {
      setIsSavingPdf(false);
    }
  };

  const allRoles = Array.isArray(carnetInfo?.allRoles) ? carnetInfo.allRoles : [];
  const primaryRole = carnetInfo?.primaryRole ?? allRoles[0] ?? null;

  return (
    <View className="gap-4">
      <View className="rounded-2xl overflow-hidden bg-slate-100 border border-slate-300 items-center justify-center min-h-[260px] p-2">
        {isLoadingPages ? (
          <MotiSkeleton width="100%" height={330} radius={14} />
        ) : frontPageUri ? (
          <Image
            source={{ uri: frontPageUri }}
            style={{ width: '100%', height: 360 }}
            resizeMode="contain"
          />
        ) : (
          <Text className="text-xs font-bold text-slate-600 text-center px-4">
            {pagesError || 'No se pudo cargar el PDF oficial del carnet.'}
          </Text>
        )}
      </View>

      

      <View className="gap-3">
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Subir foto de perfil"
          disabled={isUploading}
          onPress={handlePickAndUploadPhoto}
          className="py-3.5 px-5 rounded-2xl flex-row items-center justify-center gap-2.5 border active:opacity-90"
          style={{
            backgroundColor: '#ffffff',
            borderColor: navyColor,
          }}>
          {isUploading ? (
            <ActivityIndicator size="small" color={navyColor} />
          ) : (
            <>
              <Camera size={18} color={navyColor} />
              <Text
                className="text-xs font-black uppercase tracking-wider"
                style={{ color: navyColor }}>
                Subir foto de perfil
              </Text>
            </>
          )}
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Previsualizar carnet"
          disabled={isLoadingPages}
          onPress={handleOpenPreview}
          className="py-3.5 px-5 rounded-2xl flex-row items-center justify-center gap-2.5 active:opacity-90"
          style={{ backgroundColor: navyColor }}>
          {isLoadingPages ? (
            <ActivityIndicator size="small" color="#ffffff" />
          ) : (
            <>
              <Eye size={18} color={goldColor} />
              <Text className="text-xs font-black text-white uppercase tracking-wider">
                Previsualizar Carnet
              </Text>
            </>
          )}
        </Pressable>
      </View>

      <Modal
        visible={previewVisible}
        animationType="slide"
        transparent={true}
        onRequestClose={() => {
          setModalToast((prev) => ({ ...prev, visible: false }));
          setPreviewVisible(false);
        }}>
        <View className="flex-1 bg-black/60 justify-end">
          <View className="bg-white rounded-t-3xl p-5 max-h-[92%]">
            <View className="flex-row items-center justify-between mb-3">
              <View className="flex-row items-center gap-2">
                <FileText size={18} color={navyColor} />
                <Text className="text-base font-black text-slate-900">
                  Carnet Oficial UNEFA
                </Text>
              </View>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Cerrar previsualización"
                onPress={() => {
                  setModalToast((prev) => ({ ...prev, visible: false }));
                  setPreviewVisible(false);
                }}
                className="p-1.5 rounded-full bg-slate-100">
                <X size={18} color="#334155" />
              </Pressable>
            </View>

            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 14 }}>
              {frontPageUri && (
                <Image
                  source={{ uri: frontPageUri }}
                  style={{ width: '100%', height: 360 }}
                  resizeMode="contain"
                />
              )}
              {backPageUri && (
                <Image
                  source={{ uri: backPageUri }}
                  style={{ width: '100%', height: 360 }}
                  resizeMode="contain"
                />
              )}

              {allRoles.length > 0 ? (
                <View className="rounded-xl border border-slate-200 bg-slate-50 p-3 gap-1.5">
                  <Text className="text-[10px] font-black uppercase text-slate-500">
                    Roles en el carnet
                  </Text>
                  <View className="flex-row flex-wrap gap-1.5">
                    {allRoles.map((role, idx) => {
                      const isPrimary = role === primaryRole || idx === 0;
                      return (
                        <View
                          key={`modal-${role}-${idx}`}
                          className={`px-2 py-1 rounded-md ${
                            isPrimary
                              ? 'bg-blue-100 border border-blue-300'
                              : 'bg-white border border-slate-200'
                          }`}>
                          <Text
                            className={`text-[10px] font-black ${
                              isPrimary ? 'text-blue-800' : 'text-slate-700'
                            }`}>
                            {role}
                            {isPrimary ? ' (principal)' : ''}
                          </Text>
                        </View>
                      );
                    })}
                  </View>
                </View>
              ) : null}

              <View className="gap-2.5 pt-1 pb-2">
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Descargar PDF"
                  disabled={isSavingPdf}
                  onPress={handleConfirmDownloadPdf}
                  className="py-3.5 px-5 rounded-2xl flex-row items-center justify-center gap-2.5 active:opacity-90"
                  style={{ backgroundColor: navyColor }}>
                  {isSavingPdf ? (
                    <ActivityIndicator size="small" color="#ffffff" />
                  ) : (
                    <>
                      <Download size={18} color={goldColor} />
                      <Text className="text-xs font-black text-white uppercase tracking-wider">
                        Descargar PDF
                      </Text>
                    </>
                  )}
                </Pressable>

                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Cerrar"
                  onPress={() => {
                    setModalToast((prev) => ({ ...prev, visible: false }));
                    setPreviewVisible(false);
                  }}
                  className="py-3 px-5 rounded-2xl items-center justify-center bg-slate-100 border border-slate-200">
                  <Text className="text-xs font-black text-slate-700 uppercase tracking-wider">
                    Cerrar
                  </Text>
                </Pressable>
              </View>
            </ScrollView>
          </View>
        </View>

        <ToastBanner
          visible={modalToast.visible}
          tone={modalToast.tone}
          title={modalToast.title}
          message={modalToast.message}
          onDismiss={() => setModalToast((prev) => ({ ...prev, visible: false }))}
        />
      </Modal>
    </View>
  );
}