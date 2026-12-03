<<<<<<< HEAD
import React, { useState } from 'react';
import {
  View,
  Text,
  Pressable,
  StyleSheet,
  Image,
  Alert,
  ActivityIndicator,
} from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import * as DocumentPicker from 'expo-document-picker';
=======
/** Carga de foto de carnet: marco 3:4 con guía de tercios, rotación, reset y fuentes de captura simuladas. */
import React, { useState } from 'react';
import { View, Text, Pressable, StyleSheet } from 'react-native';
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
import {
  Camera,
  Image as ImageIcon,
  Upload,
  CheckCircle2,
  RotateCw,
  Info,
  Sparkles,
  User,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';

<<<<<<< HEAD
export interface SelectedPhotoAsset {
  uri: string;
  name: string;
  mimeType: string;
  source: 'camera' | 'gallery' | 'file';
}

interface CarnetFotoViewProps {
  config: RoleConfig;
  initialPhotoUri?: string | null;
  uploadUrl?: string;
  token?: string | null;
  onPhotoSaved?: (photoUrl: string) => Promise<void> | void;
  onSavePhoto?: (
    asset: SelectedPhotoAsset,
    rotation: number
  ) => Promise<string | void> | string | void;
=======
interface CarnetFotoViewProps {
  config: RoleConfig;
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
}

type PhotoSource = 'none' | 'camera' | 'gallery' | 'file';

<<<<<<< HEAD
function normalizeFilePart(asset: SelectedPhotoAsset): {
  uri: string;
  name: string;
  type: string;
} {
  const rawMime = (asset.mimeType || '').toLowerCase();
  const isPng =
    rawMime.includes('png') || asset.name.toLowerCase().endsWith('.png');

  const type = isPng ? 'image/png' : 'image/jpeg';
  const ext = isPng ? 'png' : 'jpg';
  const cleanBase = (asset.name || 'carnet')
    .replace(/\.[^/.]+$/, '')
    .replace(/[^a-zA-Z0-9_-]/g, '_');

  return {
    uri: asset.uri,
    name: `${cleanBase || 'carnet'}.${ext}`,
    type,
  };
}

function uploadPhotoWithXhr(
  url: string,
  token: string,
  asset: SelectedPhotoAsset,
  rotation: number
): Promise<string> {
  return new Promise((resolve, reject) => {
    const filePart = normalizeFilePart(asset);
    const formData = new FormData();
    formData.append('photo', filePart as unknown as Blob);
    formData.append('rotation', String(rotation));

    const xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('Authorization', `Bearer ${token}`);

    xhr.onload = () => {
      let parsed: any = {};
      try {
        parsed = xhr.responseText ? JSON.parse(xhr.responseText) : {};
      } catch {
        parsed = {};
      }

      if (xhr.status >= 200 && xhr.status < 300) {
        resolve(parsed?.photo_url || asset.uri);
        return;
      }

      const validationMsg = parsed?.errors
        ? Object.values(parsed.errors).flat().join(' · ')
        : null;
      reject(
        new Error(
          validationMsg ||
            parsed?.message ||
            `Error del servidor (${xhr.status}) al guardar la fotografía.`
        )
      );
    };

    xhr.onerror = () => {
      reject(new Error('Error de red al conectar con el servidor.'));
    };

    xhr.send(formData);
  });
}

export function CarnetFotoView({
  config,
  initialPhotoUri = null,
  uploadUrl,
  token,
  onPhotoSaved,
  onSavePhoto,
}: CarnetFotoViewProps) {
  const [photoSource, setPhotoSource] = useState<PhotoSource>('none');
  const [photoUri, setPhotoUri] = useState<string | null>(initialPhotoUri);
  const [photoMeta, setPhotoMeta] = useState<SelectedPhotoAsset | null>(null);
  const [rotation, setRotation] = useState(0);
  const [savedSuccess, setSavedSuccess] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [photoStatus, setPhotoStatus] = useState<'pending' | 'loaded'>(
    initialPhotoUri ? 'loaded' : 'pending'
  );

  const handleTakeCamera = async () => {
    const permission = await ImagePicker.requestCameraPermissionsAsync();
    if (!permission.granted) {
      Alert.alert(
        'Permiso requerido',
        'Permite el acceso a la cámara para tomar la foto del carnet.'
      );
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [3, 4],
      quality: 0.85,
    });

    if (!result.canceled && result.assets[0]) {
      const asset = result.assets[0];
      const payload: SelectedPhotoAsset = {
        uri: asset.uri,
        name: asset.fileName ?? `carnet_${config.cedula || 'usuario'}.jpg`,
        mimeType: asset.mimeType ?? 'image/jpeg',
        source: 'camera',
      };
      setPhotoSource('camera');
      setPhotoUri(asset.uri);
      setPhotoMeta(payload);
      setRotation(0);
      setPhotoStatus('loaded');
      setSavedSuccess(false);
    }
  };

  const handlePickGallery = async () => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      Alert.alert(
        'Permiso requerido',
        'Permite el acceso a la galería para elegir tu foto.'
      );
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [3, 4],
      quality: 0.85,
    });

    if (!result.canceled && result.assets[0]) {
      const asset = result.assets[0];
      const payload: SelectedPhotoAsset = {
        uri: asset.uri,
        name: asset.fileName ?? `carnet_${config.cedula || 'usuario'}.jpg`,
        mimeType: asset.mimeType ?? 'image/jpeg',
        source: 'gallery',
      };
      setPhotoSource('gallery');
      setPhotoUri(asset.uri);
      setPhotoMeta(payload);
      setRotation(0);
      setPhotoStatus('loaded');
      setSavedSuccess(false);
    }
  };

  const handlePickFile = async () => {
    const result = await DocumentPicker.getDocumentAsync({
      type: ['image/jpeg', 'image/png'],
      copyToCacheDirectory: true,
    });

    if (!result.canceled && result.assets[0]) {
      const file = result.assets[0];
      const payload: SelectedPhotoAsset = {
        uri: file.uri,
        name: file.name,
        mimeType: file.mimeType ?? 'image/jpeg',
        source: 'file',
      };
      setPhotoSource('file');
      setPhotoUri(file.uri);
      setPhotoMeta(payload);
      setRotation(0);
      setPhotoStatus('loaded');
      setSavedSuccess(false);
    }
=======
export function CarnetFotoView({ config }: CarnetFotoViewProps) {
  const [photoSource, setPhotoSource] = useState<PhotoSource>('none');
  const [rotation, setRotation] = useState(0);
  const [savedSuccess, setSavedSuccess] = useState(false);
  const [photoStatus, setPhotoStatus] = useState<'pending' | 'loaded'>('pending');

  const handleSelectSource = (source: PhotoSource) => {
    setPhotoSource(source);
    setPhotoStatus('loaded');
    setSavedSuccess(false);
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
  };

  const handleRotate = () => {
    setRotation((prev) => (prev + 90) % 360);
<<<<<<< HEAD
    setSavedSuccess(false);
=======
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
  };

  const handleReset = () => {
    setPhotoSource('none');
<<<<<<< HEAD
    setPhotoUri(null);
    setPhotoMeta(null);
=======
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
    setRotation(0);
    setPhotoStatus('pending');
    setSavedSuccess(false);
  };

<<<<<<< HEAD
  const handleSave = async () => {
    if (photoStatus !== 'loaded' || !photoMeta || isSaving) return;

    try {
      setIsSaving(true);
      let finalUri: string | void = undefined;

      if (uploadUrl && token) {
        finalUri = await uploadPhotoWithXhr(uploadUrl, token, photoMeta, rotation);
        if (onPhotoSaved && typeof finalUri === 'string') {
          await onPhotoSaved(finalUri);
        }
      } else if (onSavePhoto) {
        finalUri = await onSavePhoto(photoMeta, rotation);
      }

      if (typeof finalUri === 'string' && finalUri.length > 0) {
        setPhotoUri(finalUri);
      }
      setSavedSuccess(true);
    } catch (err: any) {
      Alert.alert(
        'Error al guardar',
        err?.message ?? 'No se pudo guardar la fotografía.'
      );
    } finally {
      setIsSaving(false);
=======
  const handleSave = () => {
    if (photoStatus === 'loaded') {
      setSavedSuccess(true);
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
    }
  };

  return (
    <View className="gap-5">
<<<<<<< HEAD
=======
      {/* Encabezado */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <Sparkles size={16} color={UnefaColors.goldDark} />
          <Text
            className="text-[10px] font-black tracking-widest uppercase"
            style={{ color: UnefaColors.blue }}>
            FOTOGRAFÍA INSTITUCIONAL
          </Text>
        </View>
        <Text className="text-lg font-black text-slate-900 mb-1">
          Carga de Foto para Carnet
        </Text>
        <Text className="text-xs text-slate-500 leading-relaxed">
          Opciones oficiales para capturar o adjuntar la fotografía digital de su carnet UNEFA
          en proporción obligatoria 3:4.
        </Text>
      </View>

<<<<<<< HEAD
=======
      {/* Notificación de éxito si fue guardada */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      {savedSuccess && (
        <View className="flex-row items-center gap-3 bg-emerald-50 border border-emerald-300 rounded-2xl p-4">
          <CheckCircle2 size={22} color="#059669" />
          <View className="flex-1">
            <Text className="text-[13px] font-black text-emerald-900">
              ¡Fotografía consignada con éxito!
            </Text>
            <Text className="text-[11px] text-emerald-700">
<<<<<<< HEAD
              La imagen cumple la proporción 3:4 y ha sido vinculada a su carnet digital.
=======
              La imagen cumple la proporción 3:4 y ha sido vinculada a su carnet digital 2026-I.
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
            </Text>
          </View>
        </View>
      )}

<<<<<<< HEAD
=======
      {/* Estudio de foto con marco oficial 3:4 */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-white rounded-[18px] p-5 border border-slate-200 items-center">
        <View className="flex-row justify-between w-full items-center mb-3">
          <Text className="text-xs font-black uppercase text-slate-600">
            Marco Reglamentario (3:4)
          </Text>
          <View
            className="px-2.5 py-0.5 rounded-full"
            style={{
              backgroundColor:
                photoStatus === 'loaded'
                  ? 'rgba(5, 150, 105, 0.12)'
                  : 'rgba(217, 119, 6, 0.12)',
            }}>
            <Text
              className="text-[10px] font-black"
              style={{ color: photoStatus === 'loaded' ? '#059669' : '#d97706' }}>
              {photoStatus === 'loaded' ? 'FOTO CARGADA' : 'PENDIENTE POR AGREGAR'}
            </Text>
          </View>
        </View>

<<<<<<< HEAD
=======
        {/* Contenedor con aspecto 3:4 */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
        <View
          style={[
            styles.photoFrame,
            { transform: [{ rotate: `${rotation}deg` }] },
          ]}>
<<<<<<< HEAD
          {photoStatus === 'loaded' && photoUri ? (
            <Image
              source={{ uri: photoUri }}
              resizeMode="cover"
              className="w-full h-full"
            />
=======
          {photoStatus === 'loaded' ? (
            <View className="w-full h-full items-center justify-center bg-slate-800 p-2">
              <View className="w-24 h-24 rounded-full bg-blue-100 items-center justify-center mb-2 border-2 border-amber-400">
                <User size={52} color={UnefaColors.navy} />
              </View>
              <Text className="text-xs font-black text-white text-center">
                {config.name}
              </Text>
              <Text className="text-[10px] font-bold text-amber-400 text-center">
                {config.cedula}
              </Text>
              <View className="mt-2 px-2 py-0.5 rounded bg-emerald-600/80">
                <Text className="text-[9px] font-black text-white uppercase">
                  {photoSource === 'camera'
                    ? 'Captura de Cámara'
                    : photoSource === 'gallery'
                    ? 'Imagen de Galería'
                    : 'Archivo Adjuntado'}
                </Text>
              </View>
            </View>
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
          ) : (
            <View className="w-full h-full items-center justify-center bg-slate-100 p-4">
              <View className="w-20 h-20 rounded-full bg-slate-200 items-center justify-center mb-3">
                <User size={44} color="#94a3b8" />
              </View>
              <Text className="text-xs font-black text-slate-600 text-center">
                Sin foto asignada
              </Text>
              <Text className="text-[10px] text-slate-400 text-center mt-1 leading-4">
                Seleccione una opción debajo para agregar la foto
              </Text>
            </View>
          )}

<<<<<<< HEAD
=======
          {/* Guías de composición (regla de los tercios) */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
          <View pointerEvents="none" style={styles.gridOverlay}>
            <View style={styles.gridRow}>
              <View style={[styles.gridCell, styles.borderRight, styles.borderBottom]} />
              <View style={[styles.gridCell, styles.borderRight, styles.borderBottom]} />
              <View style={[styles.gridCell, styles.borderBottom]} />
            </View>
            <View style={styles.gridRow}>
              <View style={[styles.gridCell, styles.borderRight, styles.borderBottom]} />
              <View style={[styles.gridCell, styles.borderRight, styles.borderBottom]} />
              <View style={[styles.gridCell, styles.borderBottom]} />
            </View>
            <View style={styles.gridRow}>
              <View style={[styles.gridCell, styles.borderRight]} />
              <View style={[styles.gridCell, styles.borderRight]} />
              <View style={styles.gridCell} />
            </View>
          </View>
        </View>

<<<<<<< HEAD
=======
        {/* Metadatos y controles de ajuste */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
        <View className="w-full mt-3 flex-row items-center justify-between pt-2 border-t border-slate-100">
          <Text className="text-[11px] font-mono font-bold text-slate-500">
            Proporción: 3:4 (mín. 600×800)
          </Text>
          {photoStatus === 'loaded' && (
            <View className="flex-row gap-2">
              <Pressable
                onPress={handleRotate}
                accessibilityRole="button"
                accessibilityLabel="Rotar foto 90 grados"
                className="flex-row items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-300 active:bg-slate-200">
                <RotateCw size={12} color="#334155" />
                <Text className="text-[11px] font-bold text-slate-700">Rotar</Text>
              </Pressable>
              <Pressable
                onPress={handleReset}
                accessibilityRole="button"
                accessibilityLabel="Quitar foto"
                className="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-300 active:bg-slate-200">
                <Text className="text-[11px] font-bold text-rose-600">Restablecer</Text>
              </Pressable>
            </View>
          )}
        </View>
      </View>

<<<<<<< HEAD
=======
      {/* Opciones interactivas para agregar la foto */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <Text className="text-[10px] font-black tracking-widest uppercase mb-1 text-slate-500">
          MÉTODOS DE CAPTURA DISPONIBLES
        </Text>
        <Text className="text-base font-black text-slate-900 mb-3">
          Agregar Foto del Carnet
        </Text>

        <View className="gap-2.5">
<<<<<<< HEAD
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Tomar foto con la cámara"
            onPress={handleTakeCamera}
=======
          {/* Opción 1: Cámara */}
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Tomar foto con la cámara"
            onPress={() => handleSelectSource('camera')}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
            className={`flex-row items-center gap-3.5 p-3.5 rounded-2xl border active:opacity-90 ${
              photoSource === 'camera'
                ? 'bg-blue-50/70 border-unefa-blue'
                : 'bg-slate-50 border-slate-200'
            }`}>
            <View
              className="w-11 h-11 rounded-xl items-center justify-center"
              style={{ backgroundColor: UnefaColors.navy }}>
              <Camera size={20} color="#ffffff" />
            </View>
            <View className="flex-1">
              <Text className="text-sm font-black text-slate-900">
                Tomar foto con la cámara
              </Text>
              <Text className="text-xs text-slate-500">
                Abre el sensor fotográfico con guía de encuadre
              </Text>
            </View>
            {photoSource === 'camera' && (
              <CheckCircle2 size={18} color={UnefaColors.blue} />
            )}
          </Pressable>

<<<<<<< HEAD
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Seleccionar de la galería"
            onPress={handlePickGallery}
=======
          {/* Opción 2: Galería */}
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Seleccionar de la galería"
            onPress={() => handleSelectSource('gallery')}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
            className={`flex-row items-center gap-3.5 p-3.5 rounded-2xl border active:opacity-90 ${
              photoSource === 'gallery'
                ? 'bg-blue-50/70 border-unefa-blue'
                : 'bg-slate-50 border-slate-200'
            }`}>
            <View
              className="w-11 h-11 rounded-xl items-center justify-center"
              style={{ backgroundColor: UnefaColors.gold }}>
              <ImageIcon size={20} color={UnefaColors.navy} />
            </View>
            <View className="flex-1">
              <Text className="text-sm font-black text-slate-900">
                Seleccionar de la galería
              </Text>
              <Text className="text-xs text-slate-500">
                Elige una imagen almacenada en tu dispositivo
              </Text>
            </View>
            {photoSource === 'gallery' && (
              <CheckCircle2 size={18} color={UnefaColors.blue} />
            )}
          </Pressable>

<<<<<<< HEAD
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Cargar archivo digital"
            onPress={handlePickFile}
=======
          {/* Opción 3: Subir archivo */}
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Cargar archivo digital"
            onPress={() => handleSelectSource('file')}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
            className={`flex-row items-center gap-3.5 p-3.5 rounded-2xl border active:opacity-90 ${
              photoSource === 'file'
                ? 'bg-blue-50/70 border-unefa-blue'
                : 'bg-slate-50 border-slate-200'
            }`}>
            <View
              className="w-11 h-11 rounded-xl items-center justify-center"
              style={{ backgroundColor: '#0d9488' }}>
              <Upload size={20} color="#ffffff" />
            </View>
            <View className="flex-1">
              <Text className="text-sm font-black text-slate-900">
                Cargar archivo digital
              </Text>
              <Text className="text-xs text-slate-500">
                Formatos compatibles: JPG, JPEG o PNG hasta 5 MB
              </Text>
            </View>
            {photoSource === 'file' && (
              <CheckCircle2 size={18} color={UnefaColors.blue} />
            )}
          </Pressable>
        </View>

<<<<<<< HEAD
=======
        {/* Botón Guardar */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
        {photoStatus === 'loaded' && (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Guardar foto del carnet"
<<<<<<< HEAD
            disabled={isSaving}
            onPress={handleSave}
            className="mt-4 py-3.5 rounded-xl items-center active:opacity-90"
            style={{ backgroundColor: UnefaColors.blue }}>
            {isSaving ? (
              <ActivityIndicator size="small" color="#ffffff" />
            ) : (
              <Text className="text-sm font-black text-white">
                Guardar Foto del Carnet
              </Text>
            )}
=======
            onPress={handleSave}
            className="mt-4 py-3.5 rounded-xl items-center active:opacity-90"
            style={{ backgroundColor: UnefaColors.blue }}>
            <Text className="text-sm font-black text-white">
              Guardar Foto del Carnet
            </Text>
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
          </Pressable>
        )}
      </View>

<<<<<<< HEAD
=======
      {/* Normativa y requisitos oficiales */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-slate-50 rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-2">
          <Info size={16} color={UnefaColors.blue} />
          <Text className="text-xs font-black text-slate-800">
            Requisitos Oficiales para el Carnet
          </Text>
        </View>
        <View className="gap-1.5 pl-1">
          <Text className="text-xs text-slate-600">
            • <Text className="font-bold">Proporción 3:4:</Text> La foto debe ser vertical tipo carnet.
          </Text>
          <Text className="text-xs text-slate-600">
            • <Text className="font-bold">Fondo claro y uniforme:</Text> Preferiblemente fondo blanco.
          </Text>
          <Text className="text-xs text-slate-600">
            • <Text className="font-bold">Vista frontal:</Text> Rostro y hombros completamente descubiertos.
          </Text>
          <Text className="text-xs text-slate-600">
            • <Text className="font-bold">Sin accesorios:</Text> Prohibido el uso de gorras o lentes oscuros.
          </Text>
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  photoFrame: {
    width: 195,
    height: 260,
    borderRadius: 16,
    overflow: 'hidden',
    borderWidth: 3,
    borderColor: UnefaColors.gold,
    position: 'relative',
    backgroundColor: '#0f172a',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.2,
    shadowRadius: 8,
    elevation: 5,
  },
  gridOverlay: {
    ...StyleSheet.absoluteFill,
  },
  gridRow: {
    flex: 1,
    flexDirection: 'row',
  },
  gridCell: {
    flex: 1,
  },
  borderRight: {
    borderRightWidth: StyleSheet.hairlineWidth,
    borderRightColor: 'rgba(255, 255, 255, 0.25)',
  },
  borderBottom: {
    borderBottomWidth: StyleSheet.hairlineWidth,
    borderBottomColor: 'rgba(255, 255, 255, 0.25)',
  },
});
