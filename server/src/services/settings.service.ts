import type { SettingsDTO } from '@foodtech/shared';
import { prisma } from '../utils/prisma';

const SETTINGS_ID = 1;

export const settingsService = {
  /** Returns the single settings row, creating it with defaults if needed. */
  async get(): Promise<SettingsDTO> {
    const s = await prisma.restaurantSettings.upsert({
      where: { id: SETTINGS_ID },
      update: {},
      create: { id: SETTINGS_ID },
    });
    return {
      restaurantName: s.restaurantName,
      currency: s.currency,
      taxRateBps: s.taxRateBps,
      isAcceptingOrders: s.isAcceptingOrders,
    };
  },

  async update(input: SettingsDTO): Promise<SettingsDTO> {
    await prisma.restaurantSettings.upsert({
      where: { id: SETTINGS_ID },
      update: input,
      create: { id: SETTINGS_ID, ...input },
    });
    return this.get();
  },
};
