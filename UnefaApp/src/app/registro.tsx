/** Formulario de creación de cuenta con validación de campos y confirmación de datos antes de ir al portal. */
import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  TextInput,
  Pressable,
  ActivityIndicator,
  Alert,
} from 'react-native';
import { useRouter } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { BottomNav } from '@/components/BottomNav';
import { Header } from '@/components/Header';
import { UnefaColors } from '@/constants/theme';
import {
  getCareers,
  registerStudent,
  type CareerItem,
} from '@/services/auth';

export default function RegistroScreen() {
  const router = useRouter();
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [nationality, setNationality] = useState<'V' | 'E'>('V');
  const [identityNumber, setIdentityNumber] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);

  const [careers, setCareers] = useState<CareerItem[]>([]);
  const [selectedCareerId, setSelectedCareerId] = useState<number | null>(null);
  const [loadingCareers, setLoadingCareers] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const [registered, setRegistered] = useState(false);
  const [registeredMessage, setRegisteredMessage] = useState('');
  const [qrOpen, setQrOpen] = useState(false);

  useEffect(() => {
    let active = true;

    getCareers()
      .then((list: CareerItem[]) => {
        if (!active) return;
        setCareers(list);
        if (list.length > 0) {
          setSelectedCareerId(list[0].id);
        }
      })
      .finally(() => {
        if (active) setLoadingCareers(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const selectedCareer =
    careers.find((c: CareerItem) => c.id === selectedCareerId) ?? null;

  const showErrorPopup = (message: string) => {
    Alert.alert('Error de registro', message, [{ text: 'Aceptar' }]);
  };

  const handleRegister = async () => {
    if (
      !firstName.trim() ||
      !lastName.trim() ||
      !identityNumber.trim() ||
      !email.trim() ||
      !password ||
      !confirmPassword
    ) {
      showErrorPopup('Completa todos los campos para crear tu cuenta.');
      return;
    }

    if (!selectedCareerId) {
      showErrorPopup('Selecciona una carrera para crear tu cuenta.');
      return;
    }

    if (!/^\d+$/.test(identityNumber.trim())) {
      showErrorPopup('La cédula debe contener solo números.');
      return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
      showErrorPopup('Ingresa un correo electrónico válido.');
      return;
    }

    if (password.length < 8) {
      showErrorPopup('La contraseña debe tener al menos 8 caracteres.');
      return;
    }

    if (password !== confirmPassword) {
      showErrorPopup('Las contraseñas no coinciden.');
      return;
    }

    setIsSubmitting(true);

    try {
      const response = await registerStudent({
        first_name: firstName.trim(),
        last_name: lastName.trim(),
        nationality,
        identity_number: identityNumber.trim(),
        email: email.trim().toLowerCase(),
        password,
        password_confirmation: confirmPassword,
        career_id: selectedCareerId,
      });

      const successMsg =
        response.message ||
        'Cuenta registrada.';
      setRegisteredMessage(successMsg);
      setRegistered(true);

      Alert.alert('Registro exitoso', successMsg, [
        {
          text: 'Ir al portal',
          onPress: () => router.replace('/login'),
        },
      ]);
    } catch (error: any) {
      showErrorPopup(
        String(error?.message ?? 'No se pudo completar el registro.'),
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Registro de cuenta" showBack />

      <ScrollView
        className="flex-1"
        contentContainerClassName="items-center pb-24"
        keyboardShouldPersistTaps="handled"
        nestedScrollEnabled
        showsVerticalScrollIndicator={false}>
        <View className="w-full max-w-[480px] px-4 pt-5">
          <View className="mb-4 rounded-[18px] border border-unefa-blue/15 bg-unefa-blue/[0.05] p-5">
            <Text className="mb-1 text-[11px] font-extrabold uppercase tracking-[1px] text-unefa-blue">
              Comunidad UNEFA
            </Text>
            <Text className="text-[25px] font-black text-neutral-950">
              Crear una cuenta
            </Text>
            <Text className="mt-1 text-[13px] leading-5 text-slate-600">
              Registra tus datos para acceder a los servicios digitales de la universidad.
            </Text>
          </View>

          <View className="mb-5 rounded-[22px] border border-slate-200 bg-white p-5 shadow-sm">
            {registered ? (
              <View className="items-center py-4">
                <View className="mb-4 h-16 w-16 items-center justify-center rounded-full bg-green-100">
                  <Text className="text-3xl font-black text-unefa-green">✓</Text>
                </View>
                <Text className="mb-2 text-center text-xl font-black text-neutral-950">
                  Datos validados
                </Text>
                <Text className="mb-5 text-center text-sm leading-5 text-slate-600">
                  {registeredMessage}
                </Text>
                <Pressable
                  className="w-full items-center rounded-[14px] bg-unefa-gold py-3.5"
                  onPress={() => router.replace('/login')}>
                  <Text className="font-extrabold text-unefa-navy">Ir al portal</Text>
                </Pressable>
              </View>
            ) : (
              <>
                <Text className="mb-1 text-xl font-black text-neutral-950">
                  Datos personales
                </Text>
                <Text className="mb-5 text-[13px] leading-5 text-slate-600">
                  Completa la información para solicitar tu cuenta.
                </Text>

                <View className="mb-4">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Nombres *
                  </Text>
                  <TextInput
                    className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                    value={firstName}
                    onChangeText={setFirstName}
                    autoCapitalize="words"
                    autoComplete="given-name"
                    accessibilityLabel="Nombre"
                    placeholder="Tu nombre"
                    placeholderTextColor="#94a3b8"
                  />
                </View>

                <View className="mb-4">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Apellidos *
                  </Text>
                  <TextInput
                    className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                    value={lastName}
                    onChangeText={setLastName}
                    autoCapitalize="words"
                    autoComplete="family-name"
                    accessibilityLabel="Apellido"
                    placeholder="Tu apellido"
                    placeholderTextColor="#94a3b8"
                  />
                </View>

                <View className="mb-4">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Documento de identidad *
                  </Text>
                  <View className="flex-row gap-2">
                    <View className="flex-row rounded-xl bg-slate-100 p-[3px]">
                      {(['V', 'E'] as const).map((value) => (
                        <Pressable
                          key={value}
                          className={`items-center justify-center rounded-[10px] px-3 py-2.5 ${
                            nationality === value ? 'bg-unefa-blue' : ''
                          }`}
                          onPress={() => setNationality(value)}
                          accessibilityRole="button"
                          accessibilityState={{ selected: nationality === value }}
                          accessibilityLabel={`Nacionalidad ${value}`}>
                          <Text
                            className={`text-[13px] font-extrabold ${
                              nationality === value ? 'text-white' : 'text-slate-500'
                            }`}>
                            {value}-
                          </Text>
                        </Pressable>
                      ))}
                    </View>
                    <TextInput
                      className="h-12 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                      value={identityNumber}
                      onChangeText={(value) => setIdentityNumber(value.replace(/\D/g, ''))}
                      keyboardType="numeric"
                      maxLength={12}
                      accessibilityLabel="Número de documento"
                      placeholder="Ej. 28123456"
                      placeholderTextColor="#94a3b8"
                    />
                  </View>
                </View>

                <View className="mb-4">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Correo electrónico *
                  </Text>
                  <TextInput
                    className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                    value={email}
                    onChangeText={setEmail}
                    keyboardType="email-address"
                    autoCapitalize="none"
                    autoComplete="email"
                    accessibilityLabel="Correo electrónico"
                    placeholder="nombre@correo.com"
                    placeholderTextColor="#94a3b8"
                  />
                </View>

                <View className="mb-4">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Contraseña *
                  </Text>
                  <TextInput
                    className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                    value={password}
                    onChangeText={setPassword}
                    secureTextEntry={!showPassword}
                    autoComplete="new-password"
                    accessibilityLabel="Contraseña"
                    placeholder="Mínimo 8 caracteres"
                    placeholderTextColor="#94a3b8"
                  />
                </View>

                <View className="mb-5">
                  <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                    Confirmar contraseña *
                  </Text>
                  <View className="relative justify-center">
                    <TextInput
                      className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 pr-20 text-sm text-neutral-950"
                      value={confirmPassword}
                      onChangeText={setConfirmPassword}
                      secureTextEntry={!showPassword}
                      autoComplete="new-password"
                      accessibilityLabel="Confirmar contraseña"
                      placeholder="Repite la contraseña"
                      placeholderTextColor="#94a3b8"
                    />
                    <Pressable
                      className="absolute right-3 px-2 py-1"
                      onPress={() => setShowPassword((current: boolean) => !current)}
                      accessibilityRole="button"
                      accessibilityLabel={showPassword ? 'Ocultar contraseñas' : 'Mostrar contraseñas'}>
                      <Text className="text-xs font-bold text-unefa-blue">
                        {showPassword ? 'Ocultar' : 'Mostrar'}
                      </Text>
                    </Pressable>
                  </View>
                </View>

                <View className="mb-5 rounded-2xl border border-slate-200 bg-slate-50 p-3.5">
                  <Text className="mb-1 text-[11px] font-extrabold uppercase tracking-[0.8px] text-unefa-blue">
                    Carrera seleccionada
                  </Text>
                  <Text className="mb-3 text-[15px] font-black text-neutral-950">
                    {loadingCareers
                      ? 'Cargando carreras...'
                      : selectedCareer
                        ? selectedCareer.career_name
                        : 'Sin carrera seleccionada'}
                  </Text>

                  <Text className="mb-2 text-[13px] font-bold text-neutral-950">
                    Elige tu carrera 
                  </Text>

                  {loadingCareers ? (
                    <View className="h-12 items-center justify-center rounded-xl border border-slate-300 bg-white">
                      <ActivityIndicator size="small" color={UnefaColors.blue} />
                    </View>
                  ) : (
                    <ScrollView
                      style={{ maxHeight: 220, paddingRight: 4 }}
                      nestedScrollEnabled
                      keyboardShouldPersistTaps="handled"
                      showsVerticalScrollIndicator={true}
                      persistentScrollbar={true}>
                      <View style={{ gap: 8 }}>
                        {careers.map((career: CareerItem) => {
                          const selected = selectedCareerId === career.id;
                          return (
                            <Pressable
                              key={career.id}
                              onPress={() => setSelectedCareerId(career.id)}
                              style={{
                                flexDirection: 'row',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                borderRadius: 12,
                                borderWidth: 1.5,
                                borderColor: selected ? UnefaColors.blue : '#cbd5e1',
                                backgroundColor: selected ? '#eff6ff' : '#ffffff',
                                paddingHorizontal: 14,
                                paddingVertical: 12,
                              }}>
                              <View style={{ flex: 1, paddingRight: 8 }}>
                                <Text
                                  style={{
                                    fontSize: 13,
                                    fontWeight: selected ? '800' : '600',
                                    color: selected ? UnefaColors.blue : '#0a0a0a',
                                  }}>
                                  {career.career_name}
                                </Text>
                                {career.career_code ? (
                                  <Text
                                    style={{
                                      marginTop: 2,
                                      fontSize: 11,
                                      fontWeight: '600',
                                      color: '#64748b',
                                    }}>
                                    Código: {career.career_code}
                                  </Text>
                                ) : null}
                              </View>
                              <View
                                style={{
                                  width: 20,
                                  height: 20,
                                  borderRadius: 10,
                                  borderWidth: 1.5,
                                  borderColor: selected ? UnefaColors.blue : '#94a3b8',
                                  backgroundColor: selected ? UnefaColors.blue : '#ffffff',
                                  alignItems: 'center',
                                  justifyContent: 'center',
                                }}>
                                {selected ? (
                                  <View
                                    style={{
                                      width: 8,
                                      height: 8,
                                      borderRadius: 4,
                                      backgroundColor: '#ffffff',
                                    }}
                                  />
                                ) : null}
                              </View>
                            </Pressable>
                          );
                        })}
                      </View>
                    </ScrollView>
                  )}
                </View>

                <Pressable
                  className="flex-row items-center justify-center rounded-[14px] bg-unefa-gold py-4 shadow-sm"
                  onPress={handleRegister}
                  disabled={isSubmitting || loadingCareers}
                  accessibilityRole="button">
                  {isSubmitting ? (
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                  ) : (
                    <Text className="text-[15px] font-black text-unefa-navy">
                      Crear cuenta
                    </Text>
                  )}
                </Pressable>
              </>
            )}
          </View>
        </View>
      </ScrollView>
      <BottomNav activeTab="portal" onOpenQr={() => setQrOpen(true)} />
    </SafeAreaView>
  );
}